# PHP Vanilla Blog API

## Setup
1. Clone repo & install dependencies
   ```bash
   composer install
   ```

2. Import database
   ```bash
   mysql -u root -p blog_api < migrations.sql
   ```

3. Copy `.env.example` to `.env` and update values.

4. Run server
   ```bash
   php -S localhost:8000 -t public
   ```

5. Test with Postman (register, login, create post, etc.).
