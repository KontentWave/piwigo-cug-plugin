# Filename: community_upload_guard.feature

Feature: Community root albums are upload containers only
  As a gallery owner using Community user albums
  I want the user's top-level album to accept subalbums but not direct photo uploads
  So that photos are uploaded into organized child albums instead of directly into the user root album

  Background:
    Given the Community plugin is enabled
    And Community user albums are enabled
    And a registered user "slecna1" exists with password "000"
    And "slecna1" owns a Community root album named "slecna1"
    And the album "slecna1" has a subalbum named "slecna1_album1"
    And the album "slecna1" has a subalbum named "slecna1_album2"
    And "slecna1" has Community upload permission for the root album tree

  Scenario: Owner sees child albums but not the root album as upload targets
    Given I am logged in as "slecna1"
    When I open the Community add-photos page
    Then I should not see "slecna1" in the upload target selector
    And I should see "slecna1 / slecna1_album1" in the upload target selector
    And I should see "slecna1 / slecna1_album2" in the upload target selector
    And I should see a plain-language message asking me to choose one of my subalbums for photo uploads

  Scenario: Owner can upload photos to a child album
    Given I am logged in as "slecna1"
    And I am on the Community add-photos page
    When I choose "slecna1 / slecna1_album1" as the upload target
    Then the child album should remain a valid direct upload target

  Scenario: Direct upload attempt to the root album is rejected
    Given I am logged in as "slecna1"
    When I submit a crafted Community upload request using the album "slecna1" as the target
    Then the upload should be rejected
    And the response should explain that I do not have permission to upload in this album

  Scenario: Root album preselection is corrected to an allowed child album
    Given I am logged in as "slecna1"
    When I open the Community add-photos page with the root album preselected
    Then the selected upload target should not remain "slecna1"
    And I should see that the requested upload target was adjusted

  Scenario: Owner can still create a subalbum under the root album
    Given I am logged in as "slecna1"
    And Community allows "slecna1" to create subalbums under their user root album
    When I open the Community add-photos page
    Then I should be able to choose "slecna1" as a parent for a new subalbum
    But I should not be able to choose "slecna1" as a direct photo upload target

  Scenario: Admin behavior is unchanged
    Given an administrator "admin" exists
    And I am logged in as "admin"
    When I open the Community add-photos page
    Then the plugin should not remove administrator upload targets

  Scenario: Another user cannot upload into slecna1's album tree
    Given a registered user "slecna2" exists with password "000"
    And I am logged in as "slecna2"
    When I open the Community add-photos page
    Then I should not be offered any upload target inside slecna1's album tree
    And the page may show no upload target selector if no allowed upload targets remain

  Scenario: Notice is phrased for non-technical users
    Given I am logged in as "slecna1"
    When I open the Community add-photos page
    Then I should not see technical wording about albums being containers
    And I should see a simple instruction to create or choose one of my subalbums for photo uploads
