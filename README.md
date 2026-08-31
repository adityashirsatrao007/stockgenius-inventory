# StockGenius - Inventory Management System

hey! so this is my inventory management project. I built it because I wanted to learn how real inventory systems work, and also to practice PHP with some statistical analysis.

## what it does

- manage products with SKUs, categories, and locations
- track stock in/out movements with references
- low stock alerts when quantity drops below minimum
- category management
- reports with stock value and profit margins

### AI Features (this is the interesting part)

I added some smart features that help with inventory decisions:

1. **Inventory Health Score** - calculates a 0-100 score based on stock levels, turnover rate, and dead stock percentage. helps you see at a glance if your inventory is healthy
2. **Smart Reorder Suggestions** - predicts when you'll run out of stock based on sales velocity, and suggests how much to reorder. uses weighted moving average
3. **Dead Stock Detection** - identifies products that haven't moved in 60+ days. these are products where your capital is locked up
4. **ABC Analysis** - classifies products by value contribution (Pareto principle). A items = top 80% value, B = next 15%, C = rest. helps prioritize what to track closely
5. **Category Performance** - shows which categories are performing best by stock value

## tech stack

- PHP 8 (vanilla - no frameworks)
- MySQL database
- HTML/CSS/JS
- some inline CSS (i know, i know, should move it to the stylesheet)

## setup

1. install XAMPP or WAMP
2. start Apache and MySQL
3. open phpMyAdmin, import `database.sql`
4. edit `config.php` if needed (default XAMPP has no password)
5. put folder in htdocs/www
6. go to `http://localhost/inventory-management`
7. login: admin / admin123

## database tables

- `users` - login stuff
- `categories` - product categories
- `products` - all products with SKU, prices, stock levels
- `stock_movements` - tracks every stock in/out transaction

## known issues / TODO

- [ ] the health score algorithm needs tuning - some edge cases not handled
- [ ] should add barcode scanning support
- [ ] the dead stock threshold is hardcoded to 60 days, should make it configurable
- [ ] need to add export to Excel for reports
- [ ] the ABC analysis doesn't account for sales velocity, only current value
- [ ] should add user activity logs
- [ ] the CSS needs cleanup - some inline styles from when i was debugging

## author

Aditya Shirsatrao
learning project - feedback welcome!
