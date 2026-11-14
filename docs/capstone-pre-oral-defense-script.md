# Capstone Pre-Oral Defense Script

## Objectives, Conceptual Framework, and Programming Languages

### Objectives of the Study

Good day, respected panel members. I will discuss the objectives of our study, explain our conceptual framework, and describe the technologies we used to build the system.

Our study is entitled **“Web-based Sales Recording and Product Management System for Ohaiyo Japan Surplus.”** Its main objective is to design, develop, and deploy a web-based system to improve sales recording and product and inventory management across the business's Sorsogon, Juban, and Masbate branches.

Our study has five specific objectives.

**First, to develop a product management module that organizes products and monitors stock across the three branches.** This module lets authorized users maintain product details and check branch inventory in one system, helping the business keep its product records organized and identify stock that may need attention.

**Second, to develop a module that efficiently records sales transactions.** Staff can enter an order and payment details through the sales interface. Recording transactions digitally reduces reliance on handwritten records and makes sales information easier to retrieve.

**Third, to integrate a notification system for product updates.** Authorized users can send SMS announcements about newly arrived products to registered customers, giving the business a direct way to share updates with interested customers.

**Fourth, to automatically generate sales and inventory reports.** The system organizes recorded sales and stock information into reports, making it easier for the owner to review branch activity without manually combining records.

**Fifth, to evaluate the system.** We assess the system using the ISO/IEC 25010 software quality model so that its quality can be reviewed using defined criteria rather than relying only on informal impressions.

Together, these objectives address the need for organized product records, efficient sales recording, customer updates, accessible reports, and a structured evaluation of the completed system.

### Conceptual Framework

Our conceptual framework follows the **Input-Process-Output, or IPO, model**. We explain it in relation to each objective to show how the business's information and requirements are processed into a specific system feature or evaluation result.

**For Objective 1, product and inventory management:**  
The **input** consists of product details, categories, prices, conditions, stock quantities, branch information, and the business's inventory procedures. The **process** is to enter and organize product records, associate stock with the appropriate branch, and update product or inventory information as needed. The **output** is an organized product catalog and branch inventory information that the owner and staff can access through the system.

**For Objective 2, sales recording:**  
The **input** includes the selected products, quantities, applicable prices or discounts, and payment details for a sale. The **process** is to enter the order through the sales interface, calculate the transaction, record the sale, and update the corresponding branch stock when the transaction is completed. The **output** is a digital sales record and updated inventory information, reducing the need for manual transaction and stock recording.

**For Objective 3, product notifications:**  
The **input** includes details of newly arrived products and the contact information of registered customers. The **process** is for an authorized user to prepare an announcement, choose the intended recipients, and send it through the system's SMS feature. The **output** is a product update sent to the selected customers, along with a record of the communication.

**For Objective 4, report generation:**  
The **input** is the sales and inventory information recorded in the system, including relevant dates and branch details. The **process** is to organize and summarize those records into sales, inventory, and branch reports. The **output** is accessible summaries that help the owner review business activity and support operational decisions.

**For Objective 5, system evaluation:**  
The **input** consists of the completed system, the ISO/IEC 25010 quality criteria, and feedback from the people evaluating or using the system. The **process** is to conduct the evaluation using the selected criteria and collect the respondents' assessments. The **output** is an evaluation of the system's quality that can help identify its strengths and areas for improvement.

Taken together, these five IPO flows show how each objective responds to a specific business need and contributes to the overall system.

### Programming Languages and Technologies Used

We began by setting up **Visual Studio Code** as our development workspace. It gave us one place to create, organize, and edit the files for the system.

Next, we built the web interface. We used **HTML** to structure the pages and **CSS** to style them. We used **Bootstrap** to help create consistent page layouts and interface components, and **JavaScript** to support interactive behavior in the browser.

After establishing the interface, we developed the server-side functionality with **PHP** and the **Laravel** framework. PHP handles the application's back-end logic, while Laravel provides structure for routing requests, handling application features, and connecting those features to the system's pages and data. We use Laravel's Model-View-Controller approach to organize that work.

Finally, we connected the application to **MySQL**, our relational database management system. It stores records such as users, branches, products, inventory, customers, and sales. When a transaction is completed, the application can save the sale and update the related stock records.

In short, Visual Studio Code was our workspace; HTML, CSS, Bootstrap, and JavaScript helped us build the browser interface; PHP and Laravel supported the application logic; and MySQL stored the system's records.

To conclude, the objectives describe what the system is intended to accomplish, the IPO framework explains how each objective is addressed, and the technologies show how we implemented the system.

That concludes my discussion. Thank you.

## Presenter Note — Resolve Before the Defense

The manuscript's conceptual-framework description mentions **SQLite**, but its programming-languages section and the current application configuration specify **MySQL**. This script uses MySQL to match the current system. Please make the manuscript consistent before presenting.
