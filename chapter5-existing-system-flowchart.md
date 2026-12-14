# Chapter 5: Analysis of the Existing System

## Flowchart

```mermaid
flowchart LR
    subgraph STOCK["A. Manual stock handling"]
        S([New surplus stock arrives]) --> S1[Staff receive and sort the items]
        S1 --> S2[Classify and assign prices]
        S2 --> S3[Write product and stock details in inventory records]
        S3 --> S4[Display items in the store]
        S4 --> S5[Announce new arrivals through social media]
        S5 --> S6([Wait for sale or periodic stock count])
    end

    subgraph SALES["B. Manual sales transaction"]
        C([Customer requests an item]) --> C1[Staff check the item and price using physical stock and written records]
        C1 --> D{Is the item available?}
        D -- No --> C2[Inform the customer; transaction ends]
        C2 --> E([End])
        D -- Yes --> C3[Present the item and price]
        C3 --> F{Does the customer want to buy it?}
        F -- No --> E
        F -- Yes --> C4[Check applicable discount and calculate total manually]
        C4 --> C5[Receive payment and verify the amount]
        C5 --> G{Is payment sufficient?}
        G -- No --> C6[Ask customer to pay the remaining balance]
        C6 --> C5
        G -- Yes --> C7[Calculate and give change, if any]
        C7 --> C8[Write a receipt and record the sale in the sales log]
        C8 --> H{Does the customer want another item?}
        H -- Yes --> C
        H -- No --> C9[At day end, staff tally sales and forward the report to the owner]
        C9 --> E
    end

    subgraph COUNT["C. Periodic stock reconciliation"]
        I([Periodic physical inventory count]) --> I1[Compare counted stock with handwritten inventory records]
        I1 --> J{Do the quantities match?}
        J -- Yes --> I2[Keep the records]
        J -- No --> I3[Manually investigate and reconcile the discrepancy]
        I2 --> K([End])
        I3 --> K
    end
```

**Suggested figure caption:** *Figure 5.1. Flowchart of the Existing Manual Sales and Inventory System of Ohaiyo Japan Surplus*

## Description

The existing process relies on staff checking physical products and written records. Incoming items are sorted, categorized, priced, recorded, displayed, and sometimes announced through social media. During a sale, staff check availability and price, calculate any discount and the total manually, collect payment, provide change, write a receipt, and enter the transaction in a sales log. Sales are tallied at the end of the day, while physical stock is periodically counted and compared with handwritten inventory records.

Confirm the exact timing of inventory-record updates and the reconciliation/reporting steps with the owner or staff before submitting the flowchart.
L