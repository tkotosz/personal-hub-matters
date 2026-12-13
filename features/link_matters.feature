Feature: Link matters
  In order to keep things in order
  As the owner
  I want to say a matter blocks another, comes before it, is part of it, or is related to it

  Rules:
    - A matter cannot be linked to itself.
    - Blocks, before and part of may not go round in a circle.
    - A matter blocked by an open matter waits for it.
    - The other matter sees the link from its side.

  Background:
    Given today is "2026-12-14 09:00"
    And the owner started "Get the income certificate" by "2026-12-14"
    And the owner started "Book the bank appointment" by "2026-12-21"

  Scenario: A blocked matter waits for its blocker
    When "Get the income certificate" blocks "Book the bank appointment"
    Then "Book the bank appointment" waits for "Get the income certificate"
    And "Book the bank appointment" is linked as "BLOCKED_BY" to "Get the income certificate"

  Scenario: A circle is refused
    Given "Get the income certificate" blocks "Book the bank appointment"
    When "Book the bank appointment" blocks "Get the income certificate"
    Then it is not allowed with "LINK_CYCLE"

  Scenario: A matter linked to itself is refused
    When "Book the bank appointment" blocks "Book the bank appointment"
    Then it is not allowed with "LINK_TO_ITSELF"
