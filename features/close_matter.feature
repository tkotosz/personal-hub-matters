Feature: Close a matter
  In order to finish a matter and find what came of it later
  As the owner
  I want to close it with an outcome line

  Rules:
    - A closed matter keeps its outcome line and is listed with the closed ones.
    - A recurring matter never closes.
    - A matter is closed once; reopened, its outcome line goes.
    - When a matter closes, each open matter it blocked is no longer waiting, and the owner is told.

  Background:
    Given today is "2026-12-14 09:00"

  Scenario: A matter closed with an outcome
    Given the owner started "Book the bank appointment" by "2026-12-21"
    When the owner closes it with "Booked for Dec 22, reference 4471"
    Then the matter "Book the bank appointment" is closed with "Booked for Dec 22, reference 4471"
    And the closed list shows "Book the bank appointment"
    And the radar is empty

  Scenario: A recurring matter never closes
    Given the owner started "Dentist" at "2026-06-10 10:00" every 6 months
    When the owner closes it with "done"
    Then it is not allowed with "CANNOT_CLOSE_RECURRING"

  Scenario: A matter closed twice
    Given the owner started "Book the bank appointment" by "2026-12-21"
    And the owner closed it with "Booked"
    When the owner closes it with "Booked again"
    Then it is not allowed with "ALREADY_CLOSED"

  Scenario: Reopened, the outcome goes
    Given the owner started "Book the bank appointment" by "2026-12-21"
    And the owner closed it with "Booked"
    When the owner reopens it
    Then the matter "Book the bank appointment" is open

  Scenario: The blocked matter is told
    Given the owner started "Get the income certificate" by "2026-12-14"
    And the owner started "Book the bank appointment" by "2026-12-21"
    And "Get the income certificate" blocks "Book the bank appointment"
    When the owner closes the matter "Get the income certificate" with "Picked up"
    Then the owner is notified "No longer waiting: Book the bank appointment"
    And "Book the bank appointment" waits for nothing
