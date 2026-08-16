===============================================
WATER LOSS MONETARY VALUE UPDATE
===============================================

WHAT'S NEW:
-----------
The system now calculates the MONETARY VALUE of water loss automatically!

HOW IT WORKS:
------------
1. When you record water loss (e.g., 10 KG on Aug 11)
2. System calculates average price per KG from purchases on THAT DAY
3. Example: If you purchased 100 KG for 300,000 TZS on Aug 11
   - Average = 300,000 ÷ 100 = 3,000 TZS per KG
   - Water loss = 10 KG
   - Money lost = 10 × 3,000 = 30,000 TZS

4. This money lost is then:
   - Displayed on inventory page (both KG and money)
   - Subtracted from your PROFIT calculations
   - Shown in dashboard if there's water loss today

IMPORTANT RULES:
---------------
✓ You can ONLY record water loss on dates when purchases were made
✓ Water loss reduces PROFIT, not capital
✓ System calculates average price automatically per day

DATABASE UPDATE REQUIRED:
------------------------
Run this SQL in phpMyAdmin:

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Select "chicken_mis" database
3. Click "SQL" tab
4. Copy and paste content from "add_water_loss_amount.sql"
5. Click "Go" button

Or manually add column:
ALTER TABLE inventory ADD COLUMN amount_lost DECIMAL(15,2) DEFAULT 0 AFTER water_loss;

PROFIT CALCULATION:
------------------
Old: Profit = Sales - Purchases - Expenses
New: Profit = Sales - Purchases - Expenses - Water Loss Money

PAGES UPDATED:
-------------
✓ Inventory page - Shows water loss in KG and money
✓ Dashboard - Includes water loss in Today's Net Profit
✓ Capital page - Subtracts water loss from profit calculation

ENJOY YOUR UPDATED SYSTEM!
