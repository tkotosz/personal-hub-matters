Feature: Create a matter
  In order to keep a thing of my life in one place
  As the owner
  I want to start a matter at a time, by a deadline, or without a time

  Rules:
    - A title is 1 to 200 characters, not only spaces.
    - At a time and by a deadline need a day; without a time has none.
    - A deadline has a day (and maybe a time), no duration and no recurrence.
    - A matter made is announced, and found by search.

  Background:
    Given today is "2026-12-14 09:00"

  Scenario: A matter without a time is kept, announced and searchable
    When the owner starts "Plan a bikepacking trip" without a time
    Then the matter "Plan a bikepacking trip" is open
    And it is announced as created
    And its search document says "Plan a bikepacking trip"
    And it is on the shelf

  Scenario: A deadline is on the radar
    When the owner starts "Book the bank appointment" by "2026-12-21"
    Then the radar shows "Book the bank appointment"

  Scenario: A title of only spaces is refused
    When the owner starts "   " without a time
    Then it is refused with "INVALID_TITLE"

  Scenario: A deadline without a day is refused
    When the owner starts "Renew the ID card" by ""
    Then it is refused with "INVALID_TIME"

  Scenario: A recurring deadline is refused
    When the owner starts "Pay the rent" by "2026-12-31" every month
    Then it is refused with "INVALID_TIME"
