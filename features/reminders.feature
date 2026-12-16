Feature: Reminders
  In order not to forget
  As the owner
  I want matters to remind me: deadlines more often as they near, events ahead of time

  Rules:
    - A deadline reminds 14, 7, 3, 2 and 1 days before at 09:00, on the day at 09:00, 13:00 and
      17:00, then every day at 09:00 while it is open and overdue.
    - A matter at a time reminds the day before at 18:00 and an hour before; a whole-day one (a
      birthday) 3 days before at 09:00 and on the day at 08:00.
    - Each reminder goes out once; one missed by more than a day is skipped.
    - A snoozed matter reminds nothing before the day it is snoozed until.
    - A matter without a time never reminds.
    - A reminder of a matter at a time, and of a deadline due today or overdue, is urgent: the
      phone shows it at once, even when it is idle. The others may wait until the phone wakes.

  Scenario: A deadline a week away
    Given today is "2026-12-01 10:00"
    And the owner started "Book the bank appointment" by "2026-12-21"
    And now is "2026-12-14 09:00"
    When the reminders due are sent
    Then the owner is reminded "Book the bank appointment": "Due in 7 days, on Mon 21 Dec."
    And it is sent as "normal"
    When the reminders due are sent
    Then no reminder is sent

  Scenario: Overdue every morning
    Given today is "2026-12-01 10:00"
    And the owner started "Renew the ID card" by "2026-12-10"
    And now is "2026-12-14 09:05"
    When the reminders due are sent
    Then the owner is reminded "Renew the ID card": "Overdue since Thu 10 Dec."
    And it is sent as "high"

  Scenario: Snoozed until a later day
    Given today is "2026-12-01 10:00"
    And the owner started "Book the bank appointment" by "2026-12-21"
    And the owner snoozed it until "2026-12-18"
    And now is "2026-12-14 09:00"
    When the reminders due are sent
    Then no reminder is sent

  Scenario: A birthday three days before
    Given today is "2026-12-01 10:00"
    And the owner started the birthday "Anna's birthday" on "2026-12-17" born in 1991
    And now is "2026-12-14 09:00"
    When the reminders due are sent
    Then the owner is reminded "Anna's birthday": "On Thu 17 Dec: turns 35."
    And it is sent as "normal"

  Scenario: An appointment an hour before
    Given today is "2026-12-14 08:00"
    And the owner started "Plumber" at "2026-12-14 17:30" for 60 minutes
    And now is "2026-12-14 16:30"
    When the reminders due are sent
    Then the owner is reminded "Plumber": "Today at 17:30."
    And it is sent as "high"

  Scenario: An appointment the day before
    Given today is "2026-12-14 08:00"
    And the owner started "Plumber" at "2026-12-15 17:30" for 60 minutes
    And now is "2026-12-14 18:00"
    When the reminders due are sent
    Then the owner is reminded "Plumber": "Tomorrow at 17:30."
    And it is sent as "high"

  Scenario: A matter without a time never reminds
    Given today is "2026-12-01 10:00"
    And the owner started "Plan a bikepacking trip" without a time
    And now is "2026-12-14 09:00"
    When the reminders due are sent
    Then no reminder is sent
