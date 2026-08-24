-- Sample data for local development / demo purposes.
-- All names, emails and reviews below are fictional placeholders.
-- Seller profile photos (assets/images/seller_*.jpg) are AI-generated and do not depict real people.
-- Every seeded account shares the password: Demo1234!
-- Import after schema.sql: mysql -u root -p real_estate < database/seed.sql

USE `real_estate`;

INSERT INTO `users`
  (`user_id`, `username`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `phone`, `bio`, `city`, `state`, `zip_code`, `profile_pic`)
VALUES
  (1, 'agent_arben', 'agent.arben@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Arben', 'Krasniqi', '+355 69 100 1001', 'Residential specialist covering downtown Tirana.', 'Tirana', 'Tirana County', '1001', 'assets/images/seller_arben.jpg'),
  (2, 'agent_elira', 'agent.elira@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Elira', 'Basha', '+355 69 100 1002', 'Coastal properties agent based in Durrës.', 'Durrës', 'Durrës County', '2001', 'assets/images/seller_elira.jpg'),
  (3, 'agent_dritan', 'agent.dritan@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Dritan', 'Kelmendi', '+355 69 100 1003', 'Land and new-build specialist.', 'Vlorë', 'Vlorë County', '9401', 'assets/images/seller_dritan.jpg'),
  (4, 'sara_buyer', 'sara.buyer@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'buyer', 'Sara', 'Lila', '+355 69 100 1004', NULL, 'Tirana', 'Tirana County', '1010', NULL),
  (5, 'agent_mira', 'agent.mira@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Mira', 'Hoxha', '+355 69 100 1005', 'Apartment specialist in the capital.', 'Tirana', 'Tirana County', '1001', NULL),
  (6, 'agent_gent', 'agent.gent@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Gent', 'Berisha', '+355 69 100 1006', 'Family homes and townhouses across the north.', 'Shkodër', 'Shkodër County', '4001', NULL),
  (7, 'agent_alma', 'agent.alma@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Alma', 'Krasniqi', '+355 69 100 1007', 'Central Albania relocation specialist.', 'Elbasan', 'Elbasan County', '3001', NULL),
  (8, 'agent_ilir', 'agent.ilir@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Ilir', 'Toska', '+355 69 100 1008', 'Agricultural land and rural estates.', 'Fier', 'Fier County', '9301', NULL),
  (9, 'agent_klea', 'agent.klea@example.com', '$2y$10$n2QtF2crx4YWD021AP826e3O.8/nqQ9aVcv.TOgLldZL0SPZ708RW', 'seller', 'Klea', 'Meta', '+355 69 100 1009', 'Southeastern lakeside and mountain properties.', 'Korçë', 'Korçë County', '7001', NULL);

INSERT INTO `properties`
  (`property_id`, `title`, `description`, `price`, `property_type`, `transaction_type`, `address`, `city`, `state`, `zip_code`, `main_image`, `bedrooms`, `bathrooms`, `sq_ft`, `user_id`, `status`)
VALUES
  (1, 'Modern Apartment in Downtown', 'Bright two-bedroom apartment steps from the main boulevard, recently renovated with new fixtures throughout.', 125000.00, 'Apartment', 'Sale', 'Rruga Myslym Shyri 12', 'Tirana', 'Tirana County', '1001', 'assets/images/image1.jpg', 2, 1, 950, 1, 'sold'),
  (2, 'Seaside Villa with Garden', 'Spacious villa with private garden and sea views, five minutes from the beach.', 280000.00, 'Villa', 'Sale', 'Rruga e Plazhit 4', 'Durrës', 'Durrës County', '2001', 'assets/images/image2.jpg', 3, 2, 1800, 2, 'active'),
  (3, 'Cozy Apartment Near City Center', 'Compact one-bedroom flat, ideal for young professionals, close to public transport.', 550.00, 'Apartment', 'Rent', 'Rruga Kavajes 30', 'Tirana', 'Tirana County', '1002', 'assets/images/image3.jpg', 1, 1, 600, 1, 'rented'),
  (4, 'Luxury Villa Overlooking the Sea', 'Four-bedroom luxury villa with panoramic sea views and a private pool.', 1800.00, 'Villa', 'Rent', 'Lungomare 8', 'Vlorë', 'Vlorë County', '9401', 'assets/images/image4.jpg', 4, 3, 2500, 1, 'active'),
  (5, 'Agricultural Land Plot', 'Flat, fertile plot suitable for cultivation or future development.', 75000.00, 'Land', 'Sale', 'Fshati Grabian', 'Lushnjë', 'Fier County', '9301', 'assets/images/land1.jpg', 0, 0, 10000, 2, 'active'),
  (6, 'Stylish Apartment with Balcony View', 'Two-bedroom apartment with a large balcony overlooking the old town.', 600.00, 'Apartment', 'Rent', 'Rruga 13 Dhjetori 5', 'Shkodër', 'Shkodër County', '4001', 'assets/images/apartment_rent2.jpg', 2, 1, 850, 3, 'active'),
  (7, 'Modern 2-Bedroom Apartment in Tirana Center', 'Newly built apartment in a quiet residential complex with parking.', 135000.00, 'Apartment', 'Sale', 'Rruga Sami Frasheri 18', 'Tirana', 'Tirana County', '1003', 'assets/images/blloku_apartment.jpg', 2, 1, 980, 1, 'active'),
  (8, 'Cozy Beachfront Villa in Durrës', 'Charming villa a short walk from the beach, recently refurbished.', 850.00, 'Villa', 'Rent', 'Rruga Taulantia 22', 'Durrës', 'Durrës County', '2002', 'assets/images/properties.jpg', 3, 2, 1450, 2, 'active');

INSERT INTO `reviews` (`id`, `seller_id`, `buyer_id`, `rating`, `comment`, `created_at`) VALUES
  (1, 2, 4, 4, 'Elira was very professional, though the process took slightly longer than expected.', '2026-05-15 21:31:46'),
  (2, 3, 4, 5, 'Dritan made finding our villa so easy. Extremely knowledgeable and kind.', '2026-05-15 21:31:46'),
  (3, 1, 4, 5, 'Helpful and professional agent. Would recommend!', '2026-05-15 21:53:03');

INSERT INTO `saved_properties` (`saved_id`, `user_id`, `property_id`, `saved_at`) VALUES
  (1, 4, 5, '2026-05-15 00:30:36'),
  (2, 4, 6, '2026-05-15 00:31:36'),
  (3, 4, 7, '2026-05-15 22:08:42');

INSERT INTO `user_transactions` (`transaction_id`, `user_id`, `property_id`, `transaction_type`, `transaction_date`, `amount`, `status`, `due_date`) VALUES
  (1, 4, 4, 'rental', '2026-05-15', 1800.00, 'completed', NULL),
  (2, 4, 1, 'purchase', '2026-05-15', 125000.00, 'pending', NULL),
  (3, 4, 3, 'rental', '2026-05-15', 550.00, 'pending', NULL);

ALTER TABLE `users` AUTO_INCREMENT = 5;
ALTER TABLE `properties` AUTO_INCREMENT = 9;
ALTER TABLE `reviews` AUTO_INCREMENT = 4;
ALTER TABLE `saved_properties` AUTO_INCREMENT = 4;
ALTER TABLE `user_transactions` AUTO_INCREMENT = 4;
