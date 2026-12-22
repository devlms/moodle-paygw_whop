<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace paygw_whop;

/**
 * The account form keeps saved secrets on the server.
 *
 * @package    paygw_whop
 * @category   test
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_whop\gateway
 * @covers     \paygw_whop\form\secret_element
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_whop\gateway::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\paygw_whop\form\secret_element::class)]
final class gateway_form_test extends \advanced_testcase {
    public function test_saved_secrets_stay_on_the_server_and_are_kept_when_left_empty(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $account = $this->getDataGenerator()->get_plugin_generator('core_payment')->create_payment_account();
        \core_payment\helper::save_payment_gateway((object) [
            'accountid' => $account->get('id'),
            'gateway' => 'whop',
            'enabled' => 1,
            'config' => json_encode([
                'environment' => 'sandbox',
                'companyid' => 'biz_1',
                'apikey' => 'apik_savedkey1234',
                'webhooksecret' => 'ws_savedsecret1234',
            ]),
        ]);
        $gateway = (new \core_payment\account($account->get('id')))->get_gateways(false)['whop'];
        $html = (new \core_payment\form\account_gateway(null, ['persistent' => $gateway]))->render();
        $this->assertStringContainsString('name="apikey"', $html);
        $this->assertStringNotContainsString('apik_savedkey1234', $html);
        $this->assertStringContainsString('name="webhooksecret"', $html);
        $this->assertStringNotContainsString('ws_savedsecret1234', $html);

        // Moodle checks the session key of a submitted form in the request, not in the data handed to the form.
        $_POST['sesskey'] = sesskey();
        $submit = fn(array $fields) => (new \core_payment\form\account_gateway(
            null,
            ['persistent' => $gateway],
            'post',
            '',
            null,
            true,
            $fields + ['enabled' => 1, 'environment' => 'sandbox', 'companyid' => 'biz_1'] + [
                'apikey' => '',
                'webhooksecret' => '',
                'id' => $gateway->get('id'),
                'accountid' => $account->get('id'),
                'gateway' => 'whop',
                'sesskey' => sesskey(),
                '_qf__core_payment_form_account_gateway' => 1,
            ]
        ))->get_data();
        $kept = json_decode($submit([])->config, true);
        $this->assertSame('apik_savedkey1234', $kept['apikey']);
        $this->assertSame('ws_savedsecret1234', $kept['webhooksecret']);
        $changed = json_decode($submit(['apikey' => 'apik_newkey12345'])->config, true);
        $this->assertSame('apik_newkey12345', $changed['apikey']);
        $this->assertNull($submit(['webhooksecret' => 'wrong']), 'A value of the wrong kind is refused.');
        unset($_POST['sesskey']);
    }
}
