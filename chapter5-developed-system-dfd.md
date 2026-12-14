# The Developed System

The Japan Surplus Management System was developed to help Ohaiyo Japan Surplus manage product information, branch inventory, and sales transactions in one centralized application. The system replaces manual sales calculations and stock recording with a point-of-sale (POS) process that checks product availability, calculates the subtotal and applicable discount, verifies the cash received, calculates change, records the sale, and deducts sold quantities from the correct branch's inventory.

The system also allows the owner to manage product and customer information and review sales, inventory, and branch reports. Staff members use the POS and can view products and inventory assigned to their branch. Access is separated by role: the owner has management and reporting functions, while staff members handle branch-level sales and inventory lookup.

## Context Diagram (Level 0 DFD)

The context diagram shows the Japan Surplus Management System as one process and the external entities that exchange information with it. Customers interact with the system through the staff member operating the POS.

```mermaid
flowchart LR
    Owner[Owner / Admin]
    Staff[Staff / Cashier]
    Customer[Customer]
    System((Japan Surplus Management System))

    Owner -->|Credentials; product, stock, and customer updates; report requests| System
    System -->|Access result; management confirmations; dashboard and reports| Owner
    Staff -->|Credentials; selected items, quantities, discount, and cash received| System
    System -->|Product and stock information; total, change, and sale confirmation| Staff
    Customer -->|Item request and payment, communicated at the POS| System
    System -->|Purchase total and transaction outcome, communicated by staff| Customer
```

**Suggested figure caption:** *Figure 5.2. Context Diagram of the Japan Surplus Management System*

## Level 1 DFD

The Level 1 DFD decomposes the system into its main processes and persistent data stores. A completed POS sale writes the sale and sale-item records and updates the inventory quantity for the staff member's branch.

```mermaid
flowchart LR
    Owner[Owner / Admin]
    Staff[Staff / Cashier]
    Customer[Customer]

    P1((1.0 Authenticate User))
    P2((2.0 Manage Products and Inventory))
    P3((3.0 Process POS Sale))
    P4((4.0 Manage Customer Records))
    P5((5.0 Generate Dashboard and Reports))

    D1[(D1 User Records)]
    D2[(D2 Product Catalog<br/>Products, Categories, Sets)]
    D3[(D3 Branch Inventory)]
    D4[(D4 Sales Records<br/>Sales and Sale Items)]
    D5[(D5 Customer Records)]
    D6[(D6 Branch Records)]

    Owner -->|Login credentials| P1
    Staff -->|Login credentials| P1
    D1 -->|User account and role| P1
    P1 -->|Access result| Owner
    P1 -->|Access result| Staff

    Owner -->|Product, category, set, and stock details| P2
    Staff -->|Product and stock lookup| P2
    D6 -->|Branch information| P2
    D2 -->|Existing product catalog| P2
    D3 -->|Current stock by branch| P2
    P2 -->|Product catalog updates| D2
    P2 -->|Stock allocations and adjustments| D3
    P2 -->|Product and stock information| Staff
    P2 -->|Update confirmation| Owner

    Staff -->|Cart items, quantities, discount, and cash received| P3
    Customer -->|Requested items and payment through staff| P3
    D2 -->|Product and set prices| P3
    D3 -->|Branch stock availability| P3
    P3 -->|Sale and item details| D4
    P3 -->|Deducted stock quantities| D3
    P3 -->|Total, change, and sale confirmation| Staff
    P3 -->|Purchase total and outcome through staff| Customer

    Owner -->|Customer contact details and record requests| P4
    D6 -->|Branch options| P4
    D5 -->|Existing customer records| P4
    P4 -->|Customer record changes| D5
    P4 -->|Customer list or confirmation| Owner

    Owner -->|Dashboard or report criteria| P5
    D1 -->|Staff and user information| P5
    D2 -->|Product and category information| P5
    D3 -->|Inventory balances| P5
    D4 -->|Recorded transactions| P5
    D6 -->|Branch information| P5
    P5 -->|Dashboard, sales, inventory, and branch reports| Owner
```

**Suggested figure caption:** *Figure 5.3. Level 1 Data Flow Diagram of the Japan Surplus Management System*

### Data Store Description

| Data store | Information stored |
|---|---|
| D1 User Records | User account details, roles, and branch assignments |
| D2 Product Catalog | Products, categories, prices, and product-set definitions |
| D3 Branch Inventory | Product quantities tracked for each branch |
| D4 Sales Records | Sale totals, discounts, payment received, change, and sale items |
| D5 Customer Records | Customer names, contact numbers, locations, and branch associations |
| D6 Branch Records | Branch names and related branch information |

**Scope note:** The DFD reflects the application's current workflows. It does not show supplier purchasing, online orders, or electronic payment processing because these are not part of the implemented workflows represented in the system.
