<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;

class DocumentationController extends Controller
{
    public function download($format)
    {
        $title = 'Documentation_Utilisateur_ATELIKO';

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdf.documentation', ['isPdfExport' => true]);
            return $pdf->download($title . '.pdf');
        }

        if ($format === 'word') {
            $headers = [
                'Content-type' => 'application/vnd.ms-word',
                'Content-Disposition' => 'attachment;Filename=' . $title . '.doc',
            ];

            // Pour Word, on réutilise la même vue HTML : Word interprète le HTML/CSS de base.
            $wordContent = view('pdf.documentation')->render();

            return response()->make($wordContent, 200, $headers);
        }

        abort(404);
    }
}
