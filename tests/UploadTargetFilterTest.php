<?php

use PHPUnit\Framework\TestCase;

class UploadTargetFilterTest extends TestCase
{
  public function testRootRemovedAndChildrenPreserved()
  {
    $this->assertSame(
      array(11, 12),
      cug_filter_upload_categories_by_roots(array(10, 11, 12), array(10))
    );
  }

  public function testMultipleRootsRemoved()
  {
    $this->assertSame(
      array(11, 21),
      cug_filter_upload_categories_by_roots(array(10, 11, 20, 21), array(10, 20))
    );
  }

  public function testUnrelatedTargetsPreserved()
  {
    $this->assertSame(
      array(10, 11, 12),
      cug_filter_upload_categories_by_roots(array(10, 11, 12), array(99))
    );
  }

  public function testOnlyRootLeavesNoTargets()
  {
    $this->assertSame(
      array(),
      cug_filter_upload_categories_by_roots(array(10), array(10))
    );
  }

  public function testFilterNeverAddsIds()
  {
    $this->assertSame(
      array(12),
      cug_filter_upload_categories_by_roots(array(10, 12), array(10, 99, 100))
    );
  }

  public function testNormalizationRemovesDuplicatesAndInvalidValues()
  {
    $this->assertSame(
      array(10, 11),
      cug_filter_upload_categories_by_roots(array('10', 10, 0, -1, '11'), array())
    );
  }
}
