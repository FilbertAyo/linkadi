

### Inventory and NFC Card Management System Requirements

We need to implement an inventory system for NFC cards that is integrated with staff management and package creation.

#### 1. Inventory Creation and Management (Admin Only)

* The admin should be able to create and manage NFC card inventory based on card colors (e.g., black, gray, white).
* Example:

  * 7 black NFC cards
  * 90 gray NFC cards
  * 109 white NFC cards
* Each inventory record should store:

  * Card color
  * Total quantity
  * Last updated date
* Whenever the admin updates the inventory (e.g., adds or reduces cards), the system must automatically update and display the last modified date.

---

#### 2. Staff/Admin Creation Adjustment

* Modify the existing staff/admin creation section in the dashboard slightly to accommodate future assignment of NFC cards.
* No major redesign is required—just ensure the structure allows linking staff members with assigned inventory.

---

#### 3. Assigning NFC Cards to Staff

* After creating staff/admin users and setting up inventory, the admin should be able to assign NFC cards to staff members.

* Assignment should be based on card color and quantity.

* Example:

  * Juma:

    * 2 black cards
    * 4 white cards
    * 11 gray cards
  * Another staff member:

    * Different allocations based on availability

* The system must:

  * Prevent assigning more cards than available in inventory
  * Track how many cards each staff member has per color
  * Update inventory quantities accordingly after assignment

---

#### 4. Package Creation Linked to Inventory

* Modify the package creation and update process so that:

  * Available NFC cards are pulled dynamically from the inventory
  * Only available (unassigned) cards can be used in packages
* This ensures that packages are always based on real, available stock.

---

#### General Notes

* The system should maintain consistency between inventory, staff assignments, and packages.
* All updates should reflect in real time to avoid conflicts or over-allocation.
* Keep the implementation clean, structured, and scalable.

---

If you want, I can also break this into database tables + relationships next (that’s usually where most systems go wrong).
