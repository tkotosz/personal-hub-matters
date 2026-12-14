Feature: Add items to a matter
  In order to collect what belongs to a matter
  As the owner
  I want to add notes, links and files to its timeline

  Rules:
    - A note is 1 to 10000 characters; a link an http or https address with an optional title.
    - A file is kept by the files service in the matter's folder (matters/<matter id>/...).
    - An item belongs to the matter itself; on a recurring matter it can belong to one of its
      occurrences instead, when that day is given.
    - Items are found by search.

  Background:
    Given today is "2026-12-14 09:00"

  Scenario: A link and a note in the timeline, newest first
    Given the owner started "Plan a bikepacking trip" without a time
    When the owner adds the note "Max 70 km a day"
    And the owner adds the link "https://ride-notes.example/matra-gravel" titled "Mátra hills: four quiet gravel days"
    Then the timeline of "Plan a bikepacking trip" shows "LINK, NOTE"
    And its search document says "Mátra hills"
    And the matters found by "matra gravel" are "Plan a bikepacking trip"

  Scenario: A link that is no web address is refused
    Given the owner started "Plan a bikepacking trip" without a time
    When the owner adds the link "javascript:alert(1)" titled "x"
    Then it is refused with "INVALID_ITEM"

  Scenario: A file outside the matter's folder is refused
    Given the owner started "Plan a bikepacking trip" without a time
    When the owner adds the file "activities/route.gpx"
    Then it is refused with "INVALID_ITEM"

  Scenario: A recurring matter's item belongs to the matter itself
    Given the owner started "Dentist" at "2026-06-10 10:00" every 6 months
    When the owner adds the note "Dr. Kovács, 2nd floor"
    Then the note belongs to the matter itself

  Scenario: An item for one occurrence of a recurring matter
    Given the owner started "Dentist" at "2026-06-10 10:00" every 6 months
    When the owner adds the note "Bring the X-ray" for "2027-06-10"
    Then the note belongs to the occurrence "2027-06-10"

  Scenario: An item for a day the matter does not fall on is refused
    Given the owner started "Dentist" at "2026-06-10 10:00" every 6 months
    When the owner adds the note "Bring the X-ray" for "2026-12-11"
    Then it is refused with "INVALID_DATE"
