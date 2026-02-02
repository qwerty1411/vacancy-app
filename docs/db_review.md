# Database review

## What is wrong in the original dump
- The `orders` table mixes many unrelated concerns (delivery, manager, payment, warehouse) in a single wide table, which makes it hard to maintain and slow to query.
- Monetary values use `double`, which can introduce rounding errors for prices and totals.
- There are no foreign keys between orders and order items, so referential integrity is not enforced.
- Several fields that look like fixed-size identifiers use `varchar` without clear length constraints (hashes, tokens).
- Indexing is inconsistent: some likely search fields (email, number) have no index, while other indices overlap.
- Several nullable fields look like required domain fields (`locale`, `pay_type`, `name`) and should be explicitly constrained.

## How it can be improved
- Split the order items into a separate `order_items` table with a foreign key to `orders`.
- Use `decimal` for all monetary values and weights to avoid floating point issues.
- Add explicit `unique` and `foreign key` constraints for hashes and relationships.
- Add indexes to common query fields (`create_date`, `status`, `email`, `number`).
- Use fixed-size `char` types for hashes and tokens.

The improved schema is in `db/dump_improved.sql` and is used by docker-compose initialization.
