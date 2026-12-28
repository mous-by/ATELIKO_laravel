<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Utilisateur;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppWebController extends Controller
{
    public function __construct(private WhatsAppService $whatsapp) {}

    /**
     * Reçoit le reçu (PDF et image en base64) depuis le navigateur et l'envoie via WhatsApp Business API.
     *
     * POST /whatsapp/send-receipt
     * Body JSON: { phone, pdf, image, text, reference }
     */
    public function sendReceipt(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:30',
            'pdf'   => 'nullable|string|max:8000000',
            'image' => 'nullable|string|max:8000000',
            'text'  => 'required|string|max:1000',
            'reference' => 'nullable|string|max:40|regex:/^[A-Za-z0-9-]+$/',
        ]);

        // On n'écrit qu'aux clients et aux employés de l'atelier : pas de messages vers des numéros quelconques.
        $atelierId = $request->user()->atelier_id;
        $phone = $this->whatsapp->formatPhone($request->phone);
        $connu = Client::where('atelier_id', $atelierId)->whereNotNull('contact')->pluck('contact')
            ->concat(Utilisateur::where('atelier_id', $atelierId)->whereNotNull('telephone')->pluck('telephone'))
            ->contains(fn ($numero) => $this->whatsapp->formatPhone($numero) === $phone);
        abort_unless($connu, 403, 'Ce numéro n\'appartient pas à votre atelier');

        // On retourne toujours 200 pour que le JS puisse lire result.success
        return response()->json($this->whatsapp->sendReceipt(
            $request->phone,
            $request->pdf ?? '',
            $request->image ?? '',
            $request->text,
            $request->reference ?? 'ticket',
        ));
    }

    /**
     * Indique au front si l'API WhatsApp est configurée sur ce serveur.
     * GET /whatsapp/status
     */
    public function status()
    {
        return response()->json([
            'configured' => $this->whatsapp->isConfigured(),
        ]);
    }
}
