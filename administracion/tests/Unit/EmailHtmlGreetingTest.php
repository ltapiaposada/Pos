<?php

namespace Tests\Unit;

use App\Support\EmailHtml;
use PHPUnit\Framework\TestCase;

class EmailHtmlGreetingTest extends TestCase
{
    public function test_uses_the_owner_first_name_with_a_capital_letter(): void
    {
        $this->assertSame('Nadia', EmailHtml::greetingName(['name' => 'nadia romero', 'companies' => ['Vision a tiempo']]));
        $this->assertSame('Luis', EmailHtml::greetingName(['name' => '  LUIS   david ', 'companies' => []]));
    }

    public function test_greets_the_company_team_when_the_name_is_generic_or_missing(): void
    {
        $this->assertSame('equipo de Libimar', EmailHtml::greetingName(['name' => 'Administrador Libimar', 'companies' => ['Libimar']]));
        $this->assertSame('equipo de A, B', EmailHtml::greetingName(['name' => null, 'companies' => ['A', 'B']]));
        $this->assertSame('equipo', EmailHtml::greetingName(['name' => '', 'companies' => []]));
    }

    public function test_first_name_variable_is_replaced_and_escaped(): void
    {
        $html = EmailHtml::personalize('<p>Hola {primer_nombre},</p>', ['name' => 'Ana', 'email' => 'a@b.co', 'companies' => ['X']]);
        $this->assertSame('<p>Hola Ana,</p>', $html);

        $html = EmailHtml::personalize('<p>Hola {primer_nombre},</p>', ['name' => 'Administrador', 'email' => 'a@b.co', 'companies' => ['<b>X</b>']]);
        $this->assertSame('<p>Hola equipo de &lt;b&gt;X&lt;/b&gt;,</p>', $html);
    }
}
