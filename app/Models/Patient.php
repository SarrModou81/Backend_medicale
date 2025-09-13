<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'date_naissance', 'sexe', 'profession',
        'allergies', 'antecedents_medicaux', 'mutuelle', 'numero_securite_sociale'
    ];

    protected $casts = [
        'date_naissance' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rendezVous()
    {
        return $this->hasMany(RendezVous::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }

    public function getAgeAttribute()
    {
        return $this->date_naissance ? $this->date_naissance->age : null;
    }

    // Nouvelles méthodes pour les statistiques selon le PDF
    public function getTotalRendezVousAttribute()
    {
        return $this->rendezVous()->count();
    }

    public function getRendezVousConfirmesAttribute()
    {
        return $this->rendezVous()->where('statut', 'confirme')->count();
    }

    public function getRendezVousCeMoisAttribute()
    {
        return $this->rendezVous()
            ->whereMonth('date_heure', now()->month)
            ->whereYear('date_heure', now()->year)
            ->count();
    }

    public function getMontantDepenseAttribute()
    {
        return $this->paiements()
            ->where('statut', 'reussi')
            ->sum('montant');
    }
}
