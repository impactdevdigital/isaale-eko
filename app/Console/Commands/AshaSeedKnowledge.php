<?php

namespace App\Console\Commands;

use App\Models\AshaKnowledge;
use Illuminate\Console\Command;

/**
 * Adds the client's approved answers to Asha's knowledge. Add-only: a question
 * that already exists is left alone, so staff edits are never overwritten.
 */
class AshaSeedKnowledge extends Command
{
    protected $signature = 'asha:seed-knowledge';

    protected $description = 'Add the client-approved Asha answers (skips questions already in the knowledge list)';

    /** @return array<int, array{0: string, 1: string, 2: string}> question, English, French */
    public static function entries(): array
    {
        return [
            ['Can I cancel or change my order after placing it?',
                'Sorry, orders cannot be cancelled or changed once they are placed, including adding, removing or changing items. If your situation is exceptional, I can pass it to our team.',
                'Désolée, une commande ne peut être ni annulée ni modifiée une fois passée, y compris pour ajouter, retirer ou changer des articles. Si votre situation est exceptionnelle, je peux la transmettre à notre équipe.'],
            ['Do you deliver?',
                'Home delivery is not available yet. You can order online and collect in store at 333 Main St, Saint John, for free.',
                'La livraison à domicile n’est pas encore disponible. Vous pouvez commander en ligne et récupérer gratuitement votre commande en magasin au 333 Main St, Saint John.'],
            ['How does pickup work and when can I collect my order?',
                'Collection is free at 333 Main St, Saint John, during store hours. Please wait for the "order ready" notification before you come. Staff will check your order before handing it over.',
                'Le retrait est gratuit au 333 Main St, Saint John, pendant les heures d’ouverture. Attendez la notification « commande prête » avant de venir. Notre équipe vérifie votre commande avant de vous la remettre.'],
            ['What payment methods do you accept?',
                'Online: debit and credit cards, Google Pay, Apple Pay and Interac e-Transfer, which our team confirms before preparing your order. In store: debit, credit, Interac, Google Pay, Apple Pay and cash.',
                'En ligne : cartes de débit et de crédit, Google Pay, Apple Pay et virement Interac, que notre équipe confirme avant de préparer votre commande. En magasin : débit, crédit, Interac, Google Pay, Apple Pay et espèces.'],
            ['Can I return food I changed my mind about?',
                'Food cannot be returned for a change of mind. If something is wrong with a food or grocery item, please tell us within 24 hours and the team will review it.',
                'Les aliments ne peuvent pas être retournés par simple changement d’avis. En cas de problème avec un article, prévenez-nous dans les 24 heures et l’équipe examinera votre demande.'],
            ['Can I return non-food items?',
                'Non-food items may be considered for return within 7 days if they are unused, in their original packaging and you have proof of purchase.',
                'Les articles non alimentaires peuvent être considérés pour un retour dans les 7 jours s’ils sont inutilisés, dans leur emballage d’origine, avec une preuve d’achat.'],
            ['My item is wrong, missing or damaged. What happens?',
                'I’m sorry about that. Depending on the case you may get a refund, a replacement or an exchange, decided by our team. I can’t promise an outcome, but I can pass it to them now.',
                'Je suis désolée. Selon le cas, vous pourriez obtenir un remboursement, un remplacement ou un échange, décidé par notre équipe. Je ne peux pas promettre de résultat, mais je peux leur transmettre votre demande.'],
            ['How do refunds work? Do you give store credit?',
                'Approved refunds go back to your original payment method. We do not offer store credit. I can’t guarantee approval or a date, as the team reviews each case.',
                'Les remboursements approuvés sont effectués sur le mode de paiement d’origine. Nous n’offrons pas de crédit en magasin. Je ne peux garantir ni l’approbation ni une date : l’équipe examine chaque cas.'],
            ['What if an item in my order is unavailable?',
                'We will contact you so you can approve an alternative. Nothing is substituted without your approval. If we do not hear back within 15 minutes, the item may be refunded.',
                'Nous vous contacterons pour que vous approuviez une alternative. Rien n’est remplacé sans votre accord. Sans réponse sous 15 minutes, l’article peut être remboursé.'],
            ['How does the loyalty programme work?',
                'You earn 1 point for every CA$1 spent before tax. At 100 points you unlock a CA$3 shopping reward for online or in store. Points do not expire. Tax and tips earn no points, and a refund reverses its points.',
                'Vous gagnez 1 point par tranche de 1 $ CA dépensé avant taxes. À 100 points, vous débloquez une récompense de 3 $ CA, utilisable en ligne ou en magasin. Les points n’expirent pas. Les taxes et pourboires ne rapportent pas de points, et un remboursement annule ses points.'],
            ['I am missing loyalty points or my reward does not work',
                'I’m sorry about that. I can’t change points or rewards myself, but I can pass this to our team to check.',
                'Désolée. Je ne peux pas modifier les points ni les récompenses, mais je peux transmettre votre demande à notre équipe pour vérification.'],
            ['Do you have any promotions or discount codes?',
                'I can only share offers published on our website. If you have trouble with a code, our team can help.',
                'Je peux seulement vous parler des offres publiées sur notre site. En cas de problème avec un code, notre équipe peut vous aider.'],
            ['How can I contact you?',
                'Email support@isaleeeko.com, call +1 506-333-7474, or message us on WhatsApp at +1 506 333 7474. We aim to reply within 24 hours.',
                'Écrivez à support@isaleeeko.com, appelez le +1 506-333-7474, ou écrivez-nous sur WhatsApp au +1 506 333 7474. Nous visons une réponse sous 24 heures.'],
            ['Can I change my pickup time, or collect after my selected slot?',
                'Please contact the store directly to confirm any change of pickup time, on +1 506-333-7474 (also WhatsApp) or support@isaleeeko.com.',
                'Veuillez contacter directement le magasin pour confirmer tout changement d’heure de retrait, au +1 506-333-7474 (aussi sur WhatsApp) ou à support@isaleeeko.com.'],
            ['I was charged twice',
                'I’m sorry. Please also contact your bank or payment provider. I can pass this to our team to check the transactions. Please do not share card details in chat.',
                'Désolée. Contactez aussi votre banque ou fournisseur de paiement. Je peux transmettre le dossier à notre équipe pour vérifier les transactions. Ne partagez pas vos données de carte ici.'],
        ];
    }

    public function handle(): int
    {
        $added = 0;

        foreach (self::entries() as [$question, $answer, $answerFr]) {
            if (AshaKnowledge::where('question', $question)->exists()) {
                continue;
            }

            AshaKnowledge::create(['question' => $question, 'answer' => $answer, 'answer_fr' => $answerFr]);
            $added++;
        }

        $this->info("Added {$added} entries; ".(count(self::entries()) - $added).' already existed.');

        return self::SUCCESS;
    }
}
