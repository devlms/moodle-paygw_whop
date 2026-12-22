@paygw @paygw_whop @javascript
Feature: Set up Whop in a payment account
  In order to take course payments through Whop
  As an administrator
  I save the secret keys once, and they are never shown again

  Background:
    Given the following "core_payment > payment accounts" exist:
      | name     |
      | Account1 |
    And the following config values are set as admin:
      | paygw_plugins_sortorder | paypal,whop |
    And I log in as "admin"
    And I navigate to "Payments > Payment accounts" in site administration
    And I click on "Whop" "link" in the "Account1" "table_row"

  @accessibility
  Scenario: Saved secrets stay hidden and are kept when the fields are left empty
    Given I should see "/payment/gateway/whop/webhook.php"
    And the page should meet accessibility standards
    When I set the following fields to these values:
      | Environment    | Sandbox (test)  |
      | API key        | apik_behat12345 |
      | Company ID     | biz_behat1      |
      | Webhook secret | ws_behat12345   |
      | Enable         | 1               |
    And I press "Save changes"
    And I click on "Whop" "link" in the "Account1" "table_row"
    Then the field "API key" matches value ""
    And the field "Webhook secret" matches value ""
    And I press "Save changes"
    And I should see "Whop" in the "Account1" "table_row"
    And I should not see "Enter your Whop company ID"

  Scenario: A key of the wrong kind is refused with a reason
    When I set the following fields to these values:
      | Environment    | Sandbox (test)  |
      | API key        | apik_behat12345 |
      | Company ID     | behat1          |
      | Webhook secret | ws_behat12345   |
      | Enable         | 1               |
    And I press "Save changes"
    Then I should see "Enter your Whop company ID"
