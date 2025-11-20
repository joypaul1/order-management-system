# E-Commerce Order Management System (Senior Laravel Developer Assignment)

Project for the **“Senior Laravel Developer Assignment – E-Commerce Order Management System”**. :contentReference[oaicite:2]{index=2}  

This repository contains a **scalable REST API** for an order management system with:

- Product & inventory management (with variants)
- Real-time inventory tracking & low-stock alerts
- Order workflow with stock deduction & rollback
- JWT-based authentication with roles (Admin, Vendor, Customer)
- Queue jobs for emails and background tasks
- Comprehensive Feature + Unit tests

---

## 1. Project Overview & Core Features

### 1.1 Product & Inventory Management

- Product CRUD with:
  - Unique product **slug**
  - Category & subcategory (hierarchical `categories` table via `parent_id`)
- Product variants:
  - `color` + `size` (both optional)
  - Unique **SKU** per variant (auto-generated from product slug + color + size)
  - Variant-level pricing and active/inactive flag
- Inventory:
  - Inventory per variant (`inventories` table)
  - Fields: `quantity`, `reserved_quantity`, `low_stock_threshold`
  - Real-time stock updates for:
    - Order placement (reserve stock)
    - Order status changes (deduct or restore)
  - Low stock alert via **queue job** (`SendLowStockAlertJob`)

### 1.2 Order Processing

- Create orders with multiple items
- Order status workflow:

  ```text
  Pending → Processing → Shipped → Delivered → Cancelled
