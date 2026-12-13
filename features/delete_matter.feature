Feature: Delete and restore a matter
  In order to remove a matter made by mistake
  As the owner
  I want to delete it, restorable for 30 days

  Rules:
    - A deleted matter leaves every list and search, and is restorable.
    - A matter deleted more than 30 days ago is purged.

  Background:
    Given today is "2026-12-14 09:00"
    And the owner started "Plan a bikepacking trip" without a time

  Scenario: Deleted and restored
    When the owner deletes it
    Then the shelf shows nothing
    And its search document is gone
    When the owner restores it
    Then it is on the shelf

  Scenario: Purged after 30 days
    Given the owner deleted it
    And now is "2027-01-14 09:01"
    When the deleted matters are purged
    Then it is purged

  Scenario: Search asks for every document again
    When search asks for every document again
    Then the reindex is answered with 1 document
