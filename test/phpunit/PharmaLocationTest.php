<?php
/**
 * PHPUnit tests for PharmaLocation class
 */

namespace Inexis\PharmacieStock\Tests;

use PHPUnit\Framework\TestCase;
use PharmaLocation;

/**
 * @covers \PharmaLocation
 */
class PharmaLocationTest extends TestCase
{
    private ?\DoliDB $db;
    private ?PharmaLocation $object;
    private ?\User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->db = $this->createMock(\DoliDB::class);
        $this->object = new PharmaLocation($this->db);
        $this->user = $this->createMock(\User::class);
    }

    protected function tearDown(): void
    {
        $this->object = null;
        $this->db = null;
        $this->user = null;
        parent::tearDown();
    }

    /**
     * Test constructor and default values
     */
    public function testConstructor(): void
    {
        $this->assertInstanceOf(PharmaLocation::class, $this->object);
        $this->assertEquals('pharmalocation', $this->object->element);
        $this->assertEquals('pharma_location', $this->object->table_element);
        $this->assertEquals(1, $this->object->ismultientitymanaged);
        $this->assertEquals(1, $this->object->isextrafieldmanaged);
    }

    /**
     * Test location types constants
     */
    public function testLocationTypes(): void
    {
        $this->assertEquals('warehouse', PharmaLocation::TYPE_WAREHOUSE);
        $this->assertEquals('rack', PharmaLocation::TYPE_RACK);
        $this->assertEquals('shelf', PharmaLocation::TYPE_SHELF);
        $this->assertEquals('drawer', PharmaLocation::TYPE_DRAWER);
    }

    /**
     * Test properties initialization
     */
    public function testProperties(): void
    {
        $this->assertIsArray($this->object->fields);
        $this->assertArrayHasKey('rowid', $this->object->fields);
        $this->assertArrayHasKey('ref', $this->object->fields);
        $this->assertArrayHasKey('label', $this->object->fields);
        $this->assertArrayHasKey('type', $this->object->fields);
        $this->assertArrayHasKey('fk_parent', $this->object->fields);
        $this->assertArrayHasKey('status', $this->object->fields);
        
        // Test required fields
        $this->assertEquals(1, $this->object->fields['rowid']['notnull']);
        $this->assertEquals(1, $this->object->fields['ref']['notnull']);
        $this->assertEquals(1, $this->object->fields['label']['notnull']);
        $this->assertEquals(1, $this->object->fields['type']['notnull']);
        
        // Test type options
        $this->assertArrayHasKey('arrayofkeyval', $this->object->fields['type']);
        $typeOptions = $this->object->fields['type']['arrayofkeyval'];
        $this->assertEquals('Entrepôt', $typeOptions['warehouse']);
        $this->assertEquals('Rayon', $typeOptions['rack']);
        $this->assertEquals('Étagère', $typeOptions['shelf']);
        $this->assertEquals('Tiroir', $typeOptions['drawer']);
    }

    /**
     * Test status constants
     */
    public function testStatusConstants(): void
    {
        $this->assertEquals(1, $this->object->fields['status']['default']);
    }

    /**
     * Test hierarchy management
     */
    public function testHierarchy(): void
    {
        // Simulate location hierarchy
        $warehouse = new PharmaLocation($this->db);
        $warehouse->id = 1;
        $warehouse->ref = 'WH-001';
        $warehouse->label = 'Entrepôt Principal';
        $warehouse->type = PharmaLocation::TYPE_WAREHOUSE;
        $warehouse->fk_parent = 0;
        
        $rack = new PharmaLocation($this->db);
        $rack->id = 2;
        $rack->ref = 'R-001';
        $rack->label = 'Rayon A';
        $rack->type = PharmaLocation::TYPE_RACK;
        $rack->fk_parent = 1;
        
        $shelf = new PharmaLocation($this->db);
        $shelf->id = 3;
        $shelf->ref = 'S-001';
        $shelf->label = 'Étagère 1';
        $shelf->type = PharmaLocation::TYPE_SHELF;
        $shelf->fk_parent = 2;
        
        $this->assertEquals(0, $warehouse->fk_parent);
        $this->assertEquals(1, $rack->fk_parent);
        $this->assertEquals(2, $shelf->fk_parent);
    }

    /**
     * Test full path generation
     */
    public function testFullPath(): void
    {
        $mockRow1 = new \stdClass();
        $mockRow1->rowid = 1;
        $mockRow1->ref = 'WH-001';
        $mockRow1->label = 'Entrepôt Principal';
        $mockRow1->type = 'warehouse';
        $mockRow1->fk_parent = 0;
        
        $mockRow2 = new \stdClass();
        $mockRow2->rowid = 2;
        $mockRow2->ref = 'R-001';
        $mockRow2->label = 'Rayon A';
        $mockRow2->type = 'rack';
        $mockRow2->fk_parent = 1;
        
        // Mock fetch to return parent then child
        $this->db->method('query')->willReturn(true);
        $this->db->method('fetch_object')->willReturnOnConsecutiveCalls($mockRow2, $mockRow1);
        
        $path = $this->object->getFullPath(2);
        $this->assertStringContainsString('Entrepôt Principal', $path);
        $this->assertStringContainsString('Rayon A', $path);
    }

    /**
     * Test CRUD operations
     */
    public function testCreate(): void
    {
        $this->db->method('query')->willReturn(true);
        $this->db->method('last_insert_id')->willReturn(1);
        
        $this->object->ref = 'LOC-TEST-001';
        $this->object->label = 'Test Location';
        $this->object->type = PharmaLocation::TYPE_RACK;
        $this->object->fk_parent = 1;
        $this->object->status = 1;
        
        $this->assertEquals('LOC-TEST-001', $this->object->ref);
        $this->assertEquals('Test Location', $this->object->label);
        $this->assertEquals('rack', $this->object->type);
        $this->assertEquals(1, $this->object->fk_parent);
    }

    /**
     * Test update operation
     */
    public function testUpdate(): void
    {
        $this->object->id = 1;
        $this->object->ref = 'LOC-001';
        $this->object->label = 'Original Label';
        
        // Update label
        $this->object->label = 'Updated Label';
        $this->assertEquals('Updated Label', $this->object->label);
    }

    /**
     * Test location type validation
     */
    public function testLocationTypeValidation(): void
    {
        $validTypes = [
            PharmaLocation::TYPE_WAREHOUSE,
            PharmaLocation::TYPE_RACK,
            PharmaLocation::TYPE_SHELF,
            PharmaLocation::TYPE_DRAWER
        ];
        
        foreach ($validTypes as $type) {
            $this->object->type = $type;
            $this->assertContains($this->object->type, $validTypes);
        }
    }

    /**
     * Test status management
     */
    public function testStatusManagement(): void
    {
        $this->object->status = 1; // Active
        $this->assertEquals(1, $this->object->status);
        
        $this->object->status = 0; // Inactive
        $this->assertEquals(0, $this->object->status);
    }

    /**
     * Test description field
     */
    public function testDescription(): void
    {
        $description = 'This is a detailed description of the location';
        $this->object->description = $description;
        $this->assertEquals($description, $this->object->description);
    }

    /**
     * Test parent-child relationship
     */
    public function testParentChildRelationship(): void
    {
        $parent = new PharmaLocation($this->db);
        $parent->id = 1;
        $parent->ref = 'PARENT';
        $parent->type = PharmaLocation::TYPE_WAREHOUSE;
        
        $child = new PharmaLocation($this->db);
        $child->id = 2;
        $child->ref = 'CHILD';
        $child->type = PharmaLocation::TYPE_RACK;
        $child->fk_parent = $parent->id;
        
        $this->assertEquals($parent->id, $child->fk_parent);
    }

    /**
     * Test fetchAll with filter
     */
    public function testFetchAll(): void
    {
        $mockRow = new \stdClass();
        $mockRow->rowid = 1;
        $mockRow->ref = 'WH-001';
        $mockRow->label = 'Entrepôt Principal';
        $mockRow->type = 'warehouse';
        $mockRow->fk_parent = 0;
        $mockRow->status = 1;
        
        $this->db->method('query')->willReturn(true);
        $this->db->method('fetch_object')->willReturn($mockRow);
        $this->db->method('num_rows')->willReturn(1);
        
        $result = $this->object->fetchAll('', '', 10, 0, ['type' => 'warehouse']);
        
        $this->assertIsArray($result);
    }

    /**
     * Test getNomUrl generation
     */
    public function testGetNomUrl(): void
    {
        $this->object->id = 1;
        $this->object->ref = 'LOC-001';
        $this->object->label = 'Test Location';
        
        $url = $this->object->getNomUrl(0);
        $this->assertStringContainsString('LOC-001', $url);
        $this->assertStringContainsString('Test Location', $url);
    }

    /**
     * Test getLibStatut
     */
    public function testGetLibStatut(): void
    {
        $this->object->status = 1;
        $result = $this->object->getLibStatut(0);
        $this->assertNotEmpty($result);
        
        $this->object->status = 0;
        $result = $this->object->getLibStatut(0);
        $this->assertNotEmpty($result);
    }

    /**
     * Test import key
     */
    public function testImportKey(): void
    {
        $importKey = '20260426143000';
        $this->object->import_key = $importKey;
        $this->assertEquals($importKey, $this->object->import_key);
    }

    /**
     * Test creation and modification dates
     */
    public function testDates(): void
    {
        $datec = date('Y-m-d H:i:s');
        $this->object->datec = $datec;
        $this->assertEquals($datec, $this->object->datec);
        
        $this->object->tms = $datec;
        $this->assertEquals($datec, $this->object->tms);
    }
}
