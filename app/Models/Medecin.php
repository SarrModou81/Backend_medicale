<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Medecin extends Model
{
    use HasFactory;

    protected $table = 'medecins';

    protected $fillable = [
        'user_id', 'specialite_id', 'numero_ordre', 'diplomes',
        'experience_annees', 'presentation', 'cabinet_nom', 'cabinet_adresse',
        'horaires_travail', 'duree_consultation', 'prix_consultation',
        'accepte_paiement_ligne', 'disponible'
    ];

    protected $casts = [
        'horaires_travail' => 'array',
        'accepte_paiement_ligne' => 'boolean',
        'disponible' => 'boolean',
        'prix_consultation' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function specialite()
    {
        return $this->belongsTo(Specialite::class);
    }

    public function rendezVous()
    {
        return $this->hasMany(RendezVous::class);
    }

    public function rendezVousConfirmes()
    {
        return $this->hasMany(RendezVous::class)->where('statut', 'confirme');
    }

    public function rendezVousEnAttente()
    {
        return $this->hasMany(RendezVous::class)->where('statut', 'en_attente');
    }

    public function rendezVousTermines()
    {
        return $this->hasMany(RendezVous::class)->where('statut', 'termine');
    }

    /**
     * Vérifier si le médecin est disponible à une date/heure donnée
     */
    public function estDisponible($date, $heure)
    {
        if (!$this->disponible) {
            return false;
        }

        $carbon = Carbon::parse($date . ' ' . $heure);
        $jourSemaine = strtolower($carbon->locale('fr')->dayName);

        // Vérifier si le médecin travaille ce jour
        if (!isset($this->horaires_travail[$jourSemaine])) {
            return false;
        }

        $horaires = $this->horaires_travail[$jourSemaine];
        if (!isset($horaires['debut']) || !isset($horaires['fin'])) {
            return false;
        }

        // Vérifier si l'heure est dans les horaires de travail
        $heureDebut = Carbon::parse($horaires['debut']);
        $heureFin = Carbon::parse($horaires['fin']);
        $heureRdv = Carbon::parse($heure);

        if ($heureRdv->lt($heureDebut) || $heureRdv->gte($heureFin)) {
            return false;
        }

        // Vérifier s'il n'y a pas déjà un RDV à cette heure
        $conflitRdv = $this->rendezVous()
            ->where('date_heure', $carbon)
            ->whereIn('statut', ['en_attente', 'confirme'])
            ->exists();

        return !$conflitRdv;
    }

    /**
     * Générer les créneaux disponibles pour une date donnée
     */
    public function getCreneauxDisponibles($date)
    {
        $carbon = Carbon::parse($date);
        $jourSemaine = strtolower($carbon->locale('fr')->dayName);

        if (!isset($this->horaires_travail[$jourSemaine])) {
            return [];
        }

        $horaires = $this->horaires_travail[$jourSemaine];
        if (!isset($horaires['debut']) || !isset($horaires['fin'])) {
            return [];
        }

        $creneaux = [];
        $debut = Carbon::parse($date . ' ' . $horaires['debut']);
        $fin = Carbon::parse($date . ' ' . $horaires['fin']);

        // Récupérer les RDV existants pour cette date
        $rdvExistants = $this->rendezVous()
            ->whereDate('date_heure', $date)
            ->whereIn('statut', ['en_attente', 'confirme'])
            ->pluck('date_heure')
            ->map(function ($dateHeure) {
                return Carbon::parse($dateHeure)->format('H:i');
            })->toArray();

        while ($debut->lt($fin)) {
            $heure = $debut->format('H:i');

            if (!in_array($heure, $rdvExistants)) {
                $creneaux[] = [
                    'heure' => $heure,
                    'datetime' => $debut->format('Y-m-d H:i:s'),
                    'disponible' => true
                ];
            }

            $debut->addMinutes($this->duree_consultation);
        }

        return $creneaux;
    }

    /**
     * Statistiques du médecin
     */
    public function getStatistiquesAttribute()
    {
        return [
            'total_rdv' => $this->rendezVous()->count(),
            'rdv_confirmes' => $this->rendezVousConfirmes()->count(),
            'rdv_en_attente' => $this->rendezVousEnAttente()->count(),
            'rdv_termines' => $this->rendezVousTermines()->count(),
            'rdv_ce_mois' => $this->rendezVous()
                ->whereMonth('date_heure', now()->month)
                ->whereYear('date_heure', now()->year)
                ->count(),
            'revenus_mois' => $this->rendezVous()
                ->whereMonth('date_heure', now()->month)
                ->whereYear('date_heure', now()->year)
                ->where('statut_paiement', 'paye')
                ->sum('montant'),
            'taux_confirmation' => $this->rendezVous()->count() > 0 ?
                round(($this->rendezVousConfirmes()->count() / $this->rendezVous()->count()) * 100, 2) : 0
        ];
    }

    /**
     * Prochains rendez-vous du médecin
     */
    public function getProchainRendezVousAttribute()
    {
        return $this->rendezVous()
            ->where('date_heure', '>', now())
            ->whereIn('statut', ['en_attente', 'confirme'])
            ->orderBy('date_heure', 'asc')
            ->with(['patient.user'])
            ->first();
    }

    /**
     * Vérifier si le médecin peut accepter les paiements en ligne
     */
    public function peutAccepterPaiementLigne()
    {
        return $this->accepte_paiement_ligne && $this->disponible;
    }

    /**
     * Obtenir les horaires formatés
     */
    public function getHorairesFormattesAttribute()
    {
        if (!$this->horaires_travail) {
            return [];
        }

        $horairesFormattes = [];
        $jours = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

        foreach ($jours as $jour) {
            if (isset($this->horaires_travail[$jour])) {
                $horaires = $this->horaires_travail[$jour];
                $horairesFormattes[$jour] = [
                    'actif' => true,
                    'debut' => $horaires['debut'] ?? null,
                    'fin' => $horaires['fin'] ?? null,
                    'texte' => isset($horaires['debut'], $horaires['fin']) ?
                        "{$horaires['debut']} - {$horaires['fin']}" : 'Fermé'
                ];
            } else {
                $horairesFormattes[$jour] = [
                    'actif' => false,
                    'debut' => null,
                    'fin' => null,
                    'texte' => 'Fermé'
                ];
            }
        }

        return $horairesFormattes;
    }
}
