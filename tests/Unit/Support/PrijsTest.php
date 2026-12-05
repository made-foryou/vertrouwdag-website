<?php

use App\Support\Prijs;

test('the price including vat is written in the notation of the design', function (int $centsInclVat, string $inclBtw) {
    $prijs = new Prijs($centsInclVat, 21);

    expect($prijs->inclBtw())->toBe($inclBtw);
})->with([
    'De Dag in handen' => [102850, '€1.028,50'],
    'Hand in hand' => [223850, '€2.238,50'],
    'Helemaal in handen' => [423500, '€4.235'],
]);

test('the price excluding vat is worked back from the price including vat, with cents only when it has them', function (int $centsInclVat, string $exclBtw) {
    $prijs = new Prijs($centsInclVat, 21);

    expect($prijs->exclBtw())->toBe($exclBtw);
})->with([
    'a whole amount' => [102850, '€850'],
    'thousands' => [423500, '€3.500'],
    'rounded to the nearest cent' => [102500, '€847,11'],
]);

test('the price excluding vat follows the vat percentage', function () {
    $prijs = new Prijs(102850, 9);

    expect($prijs->exclBtw())->toBe('€943,58');
});
