<?php
declare(strict_types=1);

require_once __DIR__ . '/fpdf.php';
require_once __DIR__ . '/config/store.php';

$wantedTypes = [
    'saree' => 'Saree',
    'western-dress' => 'Western Dress',
    'mens-casual' => 'Casual Wear',
    'formal' => 'Formal Wear',
];

$productsByType = [];
foreach (getProducts() as $product) {
    $category = (string) ($product['category'] ?? '');

    if (isset($wantedTypes[$category]) && !isset($productsByType[$category])) {
        $productsByType[$category] = $product;
    }
}

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetTitle('DRAPE - Few Photos, Every Type');

$pdf->SetFont('Arial', 'B', 18);
$pdf->Cell(0, 10, 'DRAPE Dress Type Samples', 0, 1, 'C');

$pdf->SetFont('Arial', '', 11);
$pdf->MultiCell(0, 7, 'Very few photos: one selected item for each main dress type.');
$pdf->Ln(3);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(235, 235, 235);
$pdf->Cell(42, 9, 'Type', 1, 0, 'C', true);
$pdf->Cell(72, 9, 'Sample Item', 1, 0, 'C', true);
$pdf->Cell(26, 9, 'Price', 1, 0, 'C', true);
$pdf->Cell(42, 9, 'Photo', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 10);
foreach ($wantedTypes as $category => $label) {
    $product = $productsByType[$category] ?? null;

    $name = $product['name'] ?? 'Sample coming soon';
    $price = isset($product['price']) ? '$' . number_format((float) $product['price'], 2) : '-';
    $imageUrl = (string) ($product['img'] ?? '');

    $pdf->Cell(42, 10, $label, 1);
    $pdf->Cell(72, 10, $name, 1);
    $pdf->Cell(26, 10, $price, 1, 0, 'R');

    if ($imageUrl !== '') {
        $pdf->SetTextColor(0, 90, 180);
        $pdf->Cell(42, 10, 'View photo', 1, 1, 'C', false, $imageUrl);
        $pdf->SetTextColor(0, 0, 0);
    } else {
        $pdf->Cell(42, 10, 'No photo', 1, 1, 'C');
    }
}

$pdf->Output('I', 'drape-dress-type-samples.pdf');
