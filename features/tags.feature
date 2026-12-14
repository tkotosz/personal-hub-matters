Feature: Tag matters
  In order to find papers and things again without keeping special folders
  As the owner
  I want to give matters tags and find them by a tag

  Rules:
    - A tag is 1 to 40 characters, not only spaces; a matter has at most 20; the same tag twice is kept once.
    - Tags match ignoring case and accents; a tag in use on other matters keeps their spelling.
    - Finding by a tag finds open and closed matters; with words too, both must match.
    - The tags in use are counted on the matters that are not deleted.
    - Tags are in the matter's search document.

  Background:
    Given today is "2026-12-14 09:00"

  Scenario: A closed matter is found again by its tag
    Given the owner started "Take the mortgage" without a time, tagged "Contract, Mortgage"
    And the owner closed it with "Signed at the bank"
    And now is "2026-12-14 10:00"
    And the owner started "Home insurance" without a time, tagged "contract"
    And the owner started "Plan a trip" without a time
    Then the matters tagged "CONTRACT" are "Home insurance, Take the mortgage"
    And the matters found by "insurance" tagged "contract" are "Home insurance"

  Scenario: A tag in use keeps its spelling
    Given the owner started "Take the mortgage" without a time, tagged "Contract"
    When the owner starts "Home insurance" without a time, tagged "contract, house"
    Then its tags are "Contract, house"

  Scenario: Accents do not matter
    Given the owner started "Rent the flat" without a time, tagged "Szerződés"
    Then the matters tagged "szerzodes" are "Rent the flat"

  Scenario: Tags are replaced and taken off
    Given the owner started "Car service" without a time, tagged "car"
    When the owner tags it "Car, garage, car"
    Then its tags are "Car, garage"
    When the owner takes its tags off
    Then it has no tags
    And nothing is tagged "car"

  Scenario: The tags in use, the most used first
    Given the owner started "Take the mortgage" without a time, tagged "Contract, Mortgage"
    And the owner started "Home insurance" without a time, tagged "Contract"
    And the owner started "Old phone contract" without a time, tagged "Contract, phone"
    And the owner deleted it
    Then the tags in use are "Contract 2, Mortgage 1"

  Scenario: Tags are in the search document
    When the owner starts "Home insurance" without a time, tagged "Contract"
    Then its search document says "Contract"

  Scenario: A tag too long is refused
    When the owner starts "Home insurance" without a time, tagged "a tag that is far too long to be a useful tag"
    Then it is refused with "INVALID_TAG"

  Scenario: More than 20 tags are refused
    When the owner starts "Home insurance" without a time, tagged "a, b, c, d, e, f, g, h, i, j, k, l, m, n, o, p, q, r, s, t, u"
    Then it is refused with "TOO_MANY_TAGS"
