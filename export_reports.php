<?php
session_start();
include "db.php";
require_once "includes/auth.php";
require_once __DIR__ . '/includes/fpdf/fpdf.php';
require_staff();

function export_pdf_sanitize(string $text): string {
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $conv = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    return $conv !== false ? $conv : $text;
}

$res = $conn->query(
    "SELECT concerns.*, users.name FROM concerns
     JOIN users ON concerns.user_id = users.id
     ORDER BY concerns.id DESC"
);

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 10, export_pdf_sanitize('Student Care - Concern Reports'), 0, 1);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 6, 'Generated ' . date('Y-m-d H:i'), 0, 1);
$pdf->Ln(2);

$pdf->SetFont('Arial', 'B', 8);
$w = [12, 32, 58, 42, 22, 24, 14, 36];
$headers = ['ID', 'Student', 'Title', 'Type', 'Priority', 'Status', 'Formal', 'Created'];
for ($i = 0; $i < count($headers); $i++) {
    $pdf->Cell($w[$i], 7, $headers[$i], 1, 0);
}
$pdf->Ln();

$pdf->SetFont('Arial', '', 7);
while ($row = $res->fetch_assoc()) {
    $name = !empty($row['is_anonymous']) ? 'Anonymous' : ($row['name'] ?? '');
    $line = [
        (string) $row['id'],
        $name,
        $row['title'] ?? '',
        $row['type'] ?? '',
        $row['priority'] ?? '',
        $row['status'] ?? '',
        !empty($row['is_ferpa']) ? 'Yes' : 'No',
        $row['created_at'] ?? '',
    ];
    for ($c = 0; $c < count($line); $c++) {
        $t = export_pdf_sanitize(mb_substr($line[$c], 0, 80));
        $pdf->Cell($w[$c], 6, $t, 1, 0);
    }
    $pdf->Ln();
}

$pdf->Output('D', 'student_care_reports_' . date('Y-m-d') . '.pdf');
exit();
