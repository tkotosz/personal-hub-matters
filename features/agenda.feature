Feature: The agenda
  In order to see what is coming
  As the owner
  I want the matters at a time day by day, with every occurrence of the recurring ones

  Rules:
    - A recurring matter falls on every day its rule gives, from its first day.
    - A monthly or yearly day that a month lacks falls on the month's last day.
    - A birthday with a first year counts the years.
    - A one-off event whose time is over leaves the agenda by itself and is listed with the closed ones.

  Background:
    Given today is "2026-12-14 09:00"

  Scenario: A weekly matter on two weekdays
    Given the owner started "Swimming" at "2026-12-01 07:00" every week on "TU,TH"
    Then the agenda from "2026-12-14" to "2026-12-20" shows "Swimming" on "2026-12-15, 2026-12-17"

  Scenario: The 31st of the month falls on the month's last day
    Given the owner started "Pay the rent" at "2026-10-31" every month
    Then the agenda from "2026-11-01" to "2027-02-28" shows "Pay the rent" on "2026-11-30, 2026-12-31, 2027-01-31, 2027-02-28"

  Scenario: A birthday counts the years
    Given the owner started the birthday "Anna's birthday" on "2026-12-17" born in 1991
    Then the agenda from "2026-12-14" to "2026-12-20" shows "Anna's birthday" turning 35 on "2026-12-17"

  Scenario: An event that is over leaves the agenda
    Given the owner started "Jazz concert" at "2026-12-14 19:30" for 150 minutes
    And now is "2026-12-14 23:00"
    Then the agenda from "2026-12-14" to "2026-12-20" shows nothing
    And the closed list shows "Jazz concert"
