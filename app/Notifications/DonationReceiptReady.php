<?php

namespace App\Notifications;

use App\Models\Donation;
use App\Models\DonationReceipt;
use App\Models\PaymentTransaction;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DonationReceiptReady extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Donation $donation,
        protected PaymentTransaction $transaction,
        protected DonationReceipt $receipt,
        protected string $receiptUrl,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your donation receipt — :number', ['number' => $this->donation->donation_number]))
            ->greeting(__('Jazakumullahu khairan, :name!', ['name' => $this->donation->donor_name]))
            ->line(__('Thank you for your donation to Taqwa Welfare Foundation. Here is your receipt:'))
            ->line(__('Donation number: :number', ['number' => $this->donation->donation_number]))
            ->line(__('Amount: :amount', ['amount' => Money::format($this->donation->amount, 'en')]))
            ->line(__('Fund: :fund', ['fund' => $this->donation->donationCategory?->name_en ?? '—']))
            ->when($this->donation->program_title_en, fn ($mail) => $mail->line(__('programs.program').': '.$this->donation->program_title_en))
            ->line(__('Transaction ID: :id', ['id' => $this->transaction->transaction_id ?? '—']))
            ->line(__('Paid on: :date', ['date' => $this->donation->paid_at?->format($this->donation->isManualPayment() ? 'd M, Y' : 'd M, Y H:i')]))
            ->action(__('View Receipt'), $this->receiptUrl);
    }
}
