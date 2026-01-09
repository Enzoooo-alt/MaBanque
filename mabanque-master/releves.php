<?php
require_once('tcpdf/tcpdf.php');
require_once 'session_check.php';
checkClientSession();

// Générer un PDF de relevé
class RelevePDF extends TCPDF {
    // Header personnalisé
    public function Header() {
        $this->SetFont('helvetica', 'B', 20);
        $this->Cell(0, 15, 'RELEVE BANCAIRE', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(10);
    }
    
    // Footer personnalisé
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// Créer le PDF
$pdf = new RelevePDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator('Ma Banque');
$pdf->SetAuthor('Ma Banque');
$pdf->SetTitle('Relevé Bancaire');
$pdf->AddPage();

// Contenu du PDF...
$html = '<h1>Relevé de Compte</h1>';
$pdf->writeHTML($html, true, false, true, false, '');

// Output
$pdf->Output('releve_'.date('Y-m-d').'.pdf', 'D');