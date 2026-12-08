<?php

it('ships a hidden sentence for when the browser cannot store the summary', function () {
    $view = $this->blade('<x-history-entry attempt="abc" test="deret-angka" detail="10 soal, 10 menit" score="7 / 10 benar" />');

    $view->assertSeeInOrder([
        '<span data-history-saved>Ringkasan hasil ini tersimpan di',
        '<span data-history-failed hidden>Ringkasan hasil ini tidak bisa disimpan karena penyimpanan browser penuh atau diblokir.</span>',
    ], false);
});
