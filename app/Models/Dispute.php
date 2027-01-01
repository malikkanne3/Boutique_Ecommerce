<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dispute extends Model
{
    public const REASONS = [
        'damaged'      => 'Produit abîmé',
        'not_conform'  => 'Produit non conforme',
        'missing'      => 'Article manquant',
        'not_received' => 'Commande non reçue',
        'other'        => 'Autre problème',
    ];

    public const STATUSES = [
        'open'           => 'Ouvert',
        'seller_replied' => 'Réponse du vendeur',
        'escalated'      => 'En arbitrage',
        'refund_pending' => 'Remboursement à effectuer',
        'refund_sent'    => 'Remboursement envoyé',
        'awaiting_client' => 'Confirmation du client attendue',
        'client_confirmed' => 'Réception confirmée',
        'resolved'       => 'Résolu',
    ];

    public const PILLS = ['open' => 'pill-warn', 'seller_replied' => 'pill-confirmed', 'escalated' => 'pill-bad', 'refund_pending' => 'pill-warn', 'refund_sent' => 'pill-confirmed', 'awaiting_client' => 'pill-warn', 'client_confirmed' => 'pill-ok', 'resolved' => 'pill-ok'];

    public const RESOLUTIONS = [
        'refund'    => 'Remboursement',
        'exchange'  => 'Échange du produit',
        'no_action' => 'Aucune suite donnée',
        'agreement' => 'Accord trouvé entre les parties',
    ];

    /** Ce que le client demande à l'ouverture du litige. */
    public const REQUESTS = [
        'refund'        => 'Être remboursé',
        'return_refund' => 'Renvoyer le produit et être remboursé',
        'exchange'      => 'Échanger le produit',
    ];

    public const RETURN_STATUSES = ['awaiting' => 'Retour du produit attendu', 'received' => 'Produit reçu par le vendeur'];
    public const REFUND_STATUSES = ['pending' => 'Remboursement à effectuer', 'done' => 'Remboursé'];

    protected $fillable = ['order_id', 'user_id', 'seller_id', 'reason', 'description', 'status', 'resolution', 'admin_decision', 'resolved_at',
        'request_type', 'return_status', 'return_note', 'refund_amount', 'refund_status', 'refund_note', 'refunded_at',
        'refund_decision', 'refund_refusal_reason', 'refund_proof_path', 'refund_proof_name', 'client_confirm_status', 'client_confirm_requested_at', 'client_confirmed_at'];

    protected $casts = ['resolved_at' => 'datetime', 'refunded_at' => 'datetime', 'refund_amount' => 'decimal:2', 'client_confirm_requested_at' => 'datetime', 'client_confirmed_at' => 'datetime'];

    public function getRequestLabelAttribute(): ?string { return $this->request_type ? (self::REQUESTS[$this->request_type] ?? null) : null; }
    public function getFormattedRefundAttribute(): ?string { return $this->refund_amount !== null ? number_format((float) $this->refund_amount, 0, ',', ' ') . ' FCFA' : null; }

    public function order()    { return $this->belongsTo(Order::class); }
    public function client()   { return $this->belongsTo(User::class, 'user_id'); }
    public function seller()   { return $this->belongsTo(User::class, 'seller_id'); }
    public function messages() { return $this->hasMany(DisputeMessage::class)->oldest(); }

    public function getReasonLabelAttribute(): string  { return self::REASONS[$this->reason] ?? 'Autre problème'; }
    public function getStatusLabelAttribute(): string  { return self::STATUSES[$this->status] ?? $this->status; }
    public function getPillClassAttribute(): string    { return self::PILLS[$this->status] ?? 'pill-off'; }
    public function getResolutionLabelAttribute(): ?string { return $this->resolution ? (self::RESOLUTIONS[$this->resolution] ?? $this->resolution) : null; }
    public function getIsOpenAttribute(): bool         { return $this->status !== 'resolved'; }
}
