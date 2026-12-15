<?php

namespace Tests\Feature;

use Tests\TestCase;

class EksporSiasnTest extends TestCase
{
    public function test_tamu_tidak_bisa_membuka_ekspor_siasn(): void
    {
        $this->get(route('admin.ekspor-siasn'))->assertRedirect();
        $this->get(route('admin.ekspor-siasn.excel-potensi', ['idEvent' => 1]))->assertRedirect();
        $this->get(route('admin.ekspor-siasn.excel-pspk', ['idEvent' => 1]))->assertRedirect();
        $this->get(route('admin.ekspor-siasn.pdf-zip'))->assertRedirect();
    }
}
