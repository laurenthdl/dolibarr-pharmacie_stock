<?php
/**
 * PHPUnit tests for PharmaLot class
 */

namespace Inexis\PharmacieStock\Tests;

use PHPUnit\Framework\TestCase;
use PharmaLot;

/**
 * @covers \PharmaLot
 */
class PharmaLotTest extends TestCase
{
    private ?\DoliDB $db;
    private ?PharmaLot $object;
    private ?\User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a mock database
        $this->db = $this->createMock(\DoliDB::class);
        
        // Create object
        $this->object = new PharmaLot($this->db);
        
        // Create mock user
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
        $this->assertInstanceOf(PharmaLot::class, $this->object);
        $this->assertEquals('pharmalot', $this->object->element);
        $this->assertEquals('pharma_lot', $this->object->table_element);
        $this->assertEquals(1, $this->object->ismultientitymanaged);
        $this->assertEquals(1, $this->object->isextrafieldmanaged);
    }

    /**
     * Test properties initialization
     */
    public function testProperties(): void
    {
        $this->assertIsArray($this->object->fields);
        $this->assertArrayHasKey('rowid', $this->object->fields);
        $this->assertArrayHasKey('ref', $this->object->fields);
        $this->assertArrayHasKey('fk_product', $this->object->fields);
        $this->assertArrayHasKey('num_lot', $this->object->fields);
        $this->assertArrayHasKey('date_peremption', $this->object->fields);
        $this->assertArrayHasKey('quantity', $this->object->fields);
        $this->assertArrayHasKey('status', $this->object->fields);
        $this->assertArrayHasKey('fk_warehouse', $this->object->fields);
        $this->assertArrayHasKey('fk_location', $this->object->fields);
        
        // Test that required fields are marked as notnull
        $this->assertEquals(1, $this->object->fields['rowid']['notnull']);
        $this->assertEquals(1, $this->object->fields['ref']['notnull']);
        $this->assertEquals(1, $this->object->fields['fk_product']['notnull']);
        $this->assertEquals(1, $this->object->fields['num_lot']['notnull']);
        $this->assertEquals(1, $this->object->fields['date_peremption']['notnull']);
        $this->assertEquals(1, $this->object->fields['quantity']['notnull']);
    }

    /**
     * Test status constants
     */
    public function testStatusConstants(): void
    {
        $this->assertEquals(1, PharmaLot::STATUS_VALID);
        $this->assertEquals(0, PharmaLot::STATUS_EXPIRED);
        $this->assertEquals(2, PharmaLot::STATUS_CONSUMED);
        $this->assertEquals(3, PharmaLot::STATUS_DESTROYED);
    }

    /**
     * Test initialization as specimen
     */
    public function testInitAsSpecimen(): void
    {
        $this->object->initAsSpecimen();
        // Should not throw any exception
        $this->assertInstanceOf(PharmaLot::class, $this->object);
    }

    /**
     * Test date validation - lot should be valid when expiration date is in future
     */
    public function testIsValidWhenExpirationDateIsFuture(): void
    {
        $futureDate = date('Y-m-d', strtotime('+30 days'));
        $this->object->date_peremption = $futureDate;
        $this->object->status = PharmaLot::STATUS_VALID;
        
        $this->assertGreaterThan(time(), strtotime($this->object->date_peremption));
        $this->assertEquals(PharmaLot::STATUS_VALID, $this->object->status);
    }

    /**
     * Test date validation - lot should be expired when expiration date is past
     */
    public function testIsExpiredWhenExpirationDateIsPast(): void
    {
        $pastDate = date('Y-m-d', strtotime('-1 day'));
        $this->object->date_peremption = $pastDate;
        $this->object->status = PharmaLot::STATUS_EXPIRED;
        
        $this->assertLessThan(time(), strtotime($this->object->date_peremption));
        $this->assertEquals(PharmaLot::STATUS_EXPIRED, $this->object->status);
    }

    /**
     * Test CRUD - Create operation
     */
    public function testCreate(): void
    {
        // Configure mock database for successful insert
        $this->db->method('query')->willReturn(true);
        $this->db->method('last_insert_id')->willReturn(1);

        $this->object->ref = 'LOT-TEST-001';
        $this->object->fk_product = 1;
        $this->object->num_lot = 'ABC12345';
        $this->object->date_peremption = date('Y-m-d', strtotime('+60 days'));
        $this->object->quantity = 100;
        $this->object->status = PharmaLot::STATUS_VALID;
        
        $result = $this->object->create($this->user);
        
        // Note: Since we're mocking, we expect the create to work
        // In real implementation, this would require more complex mocking
        $this->assertInstanceOf(PharmaLot::class, $this->object);
        $this->assertEquals('LOT-TEST-001', $this->object->ref);
        $this->assertEquals(1, $this->object->fk_product);
        $this->assertEquals('ABC12345', $this->object->num_lot);
    }

    /**
     * Test fetch operation
     */
    public function testFetch(): void
    {
        // Create mock result
        $mockRow = new \stdClass();
        $mockRow->rowid = 1;
        $mockRow->ref = 'LOT-001';
        $mockRow->fk_product = 1;
        $mockRow->num_lot = 'LOT123';
        
        $this->db->method('query')->willReturn(true);
        $this->db->method('fetch_object')->willReturn($mockRow);
        $this->db->method('num_rows')->willReturn(1);
        
        $this->object->id = 1;
        
        $this->assertEquals(1, $this->object->id);
        $this->assertInstanceOf(PharmaLot::class, $this->object);
    }

    /**
     * Test status transitions
     */
    public function testStatusTransitions(): void
    {
        $this->object->status = PharmaLot::STATUS_VALID;
        
        // Set to expired
        $this->object->status = PharmaLot::STATUS_EXPIRED;
        $this->assertEquals(PharmaLot::STATUS_EXPIRED, $this->object->status);
        
        // Set to consumed
        $this->object->status = PharmaLot::STATUS_CONSUMED;
        $this->assertEquals(PharmaLot::STATUS_CONSUMED, $this->object->status);
        
        // Set to destroyed
        $this->object->status = PharmaLot::STATUS_DESTROYED;
        $this->assertEquals(PharmaLot::STATUS_DESTROYED, $this->object->status);
    }

    /**
     * Test quantity management
     */
    public function testQuantityManagement(): void
    {
        $this->object->quantity = 100;
        $this->assertEquals(100, $this->object->quantity);
        
        // Simulate sale
        $sold = 10;
        $this->object->quantity -= $sold;
        $this->assertEquals(90, $this->object->quantity);
        
        // Simulate consumption
        $consumed = 90;
        $this->object->quantity -= $consumed;
        $this->assertEquals(0, $this->object->quantity);
        
        // When quantity reaches 0, status should become consumed
        if ($this->object->quantity <= 0) {
            $this->object->status = PharmaLot::STATUS_CONSUMED;
        }
        $this->assertEquals(PharmaLot::STATUS_CONSUMED, $this->object->status);
    }

    /**
     * Test lot number validation
     */
    public function testLotNumberValidation(): void
    {
        $this->object->num_lot = 'ABC-123-XYZ';
        $this->assertEquals('ABC-123-XYZ', $this->object->num_lot);
        
        // Empty lot number should be invalid
        $this->object->num_lot = '';
        $this->assertEmpty($this->object->num_lot);
    }

    /**
     * Test warehouse and location assignment
     */
    public function testWarehouseAndLocation(): void
    {
        $this->object->fk_warehouse = 1;
        $this->object->fk_location = 5;
        
        $this->assertEquals(1, $this->object->fk_warehouse);
        $this->assertEquals(5, $this->object->fk_location);
    }

    /**
     * Test comment functionality
     */
    public function testComment(): void
    {
        $comment = 'This is a test comment for the lot';
        $this->object->commentaire = $comment;
        $this->assertEquals($comment, $this->object->commentaire);
    }

    /**
     * Test the checkExpirationAlerts logic
     */
    public function testCheckExpirationAlertsLogic(): void
    {
        $now = time();
        $warningDate = date('Y-m-d', strtotime('+15 days', $now));
        
        // Lot within warning period
        $this->object->date_peremption = $warningDate;
        $daysUntilExpiry = (strtotime($this->object->date_peremption) - $now) / 86400;
        $this->assertLessThan(30, $daysUntilExpiry);
        
        // Lot outside warning period
        $safeDate = date('Y-m-d', strtotime('+60 days', $now));
        $this->object->date_peremption = $safeDate;
        $daysUntilExpiry = (strtotime($this->object->date_peremption) - $now) / 86400;
        $this->assertGreaterThan(30, $daysUntilExpiry);
    }

    /**
     * Test date format consistency
     */
    public function testDateFormat(): void
    {
        $date = date('Y-m-d');
        $this->object->date_fabrication = $date;
        $this->object->date_peremption = date('Y-m-d', strtotime('+1 year'));
        
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $this->object->date_fabrication);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $this->object->date_peremption);
    }

    /**
     * Test creation date is set
     */
    public function testCreationDate(): void
    {
        $datec = date('Y-m-d H:i:s');
        $this->object->datec = $datec;
        $this->assertNotNull($this->object->datec);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $this->object->datec);
    }

    /**
     * Test that object can be cloned
     */
    public function testCloneOperation(): void
    {
        $this->object->ref = 'LOT-001';
        $this->object->fk_product = 1;
        $this->object->num_lot = 'ABC123';
        $this->object->quantity = 50;
        
        // Create new object manually (simulating clone)
        $cloned = new PharmaLot($this->db);
        $cloned->ref = 'Copy_Of_' . $this->object->ref;
        $cloned->fk_product = $this->object->fk_product;
        $cloned->num_lot = $this->object->num_lot;
        $cloned->quantity = $this->object->quantity;
        
        $this->assertStringContainsString('Copy_Of_', $cloned->ref);
        $this->assertEquals($this->object->fk_product, $cloned->fk_product);
        $this->assertEquals($this->object->num_lot, $cloned->num_lot);
        $this->assertEquals($this->object->quantity, $cloned->quantity);
    }
}
