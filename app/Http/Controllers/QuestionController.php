<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductQuestion;
use App\Services\Notifier;

/** Questions / réponses sur les produits. */
class QuestionController extends Controller
{
    public function store(Product $product)
    {
        $me = auth()->user();
        if ($product->seller_id && (int) $product->seller_id === $me->id) {
            return back()->with('error', 'Vous ne pouvez pas poser une question sur votre propre produit.');
        }
        $data = request()->validate(['question' => 'required|string|min:5|max:500'], [
            'question.required' => 'Écrivez votre question.', 'question.min' => 'Votre question est trop courte.',
        ]);

        $q = ProductQuestion::create(['product_id' => $product->id, 'user_id' => $me->id, 'question' => trim($data['question'])]);
        if ($product->seller_id) {
            Notifier::notify($product->seller_id, '❓ Nouvelle question', $me->name . ' : « ' . mb_strimwidth($q->question, 0, 90, '…') . ' »', 'question-circle', 'info', route('shop.show', $product, false) . '#questions', $me->id);
        }

        return redirect(route('shop.show', $product) . '#questions')->with('success', 'Question envoyée : le vendeur vous répondra ici.');
    }

    public function answer(ProductQuestion $question)
    {
        $me = auth()->user();
        $question->loadMissing('product');
        abort_unless($me->isAdmin() || ($question->product && (int) $question->product->seller_id === $me->id), 403);
        $data = request()->validate(['answer' => 'required|string|min:2|max:1000']);

        $question->update(['answer' => trim($data['answer']), 'answered_by' => $me->id, 'answered_at' => now()]);
        Notifier::notify($question->user_id, '💬 Réponse à votre question', mb_strimwidth($question->answer, 0, 100, '…'), 'chat-quote', 'info', route('shop.show', $question->product, false) . '#questions', $me->id);

        return back()->with('success', 'Réponse publiée.');
    }

    /** Supprimer une question : son auteur, le vendeur du produit ou l'administrateur. */
    public function destroy(ProductQuestion $question)
    {
        $me = auth()->user();
        $question->loadMissing('product');
        abort_unless($me->isAdmin() || $question->user_id === $me->id || ($question->product && (int) $question->product->seller_id === $me->id), 403);
        $question->delete();

        return back()->with('success', 'Question supprimée.');
    }

    /** VENDEUR : toutes les questions sur ses produits (sans réponse d'abord). */
    public function index()
    {
        $questions = ProductQuestion::with(['product', 'user'])
            ->whereHas('product', fn ($q) => $q->where('seller_id', auth()->id()))
            ->orderByRaw('answer IS NOT NULL')->latest()->paginate(20);

        return view('vendeur.questions', compact('questions'));
    }
}
