-- Cloudflare D1 (SQLite) Schema & Seed Data for Directory Management System

CREATE TABLE IF NOT EXISTS tbladmin (
  ID INTEGER PRIMARY KEY AUTOINCREMENT,
  AdminName TEXT DEFAULT NULL,
  UserName TEXT DEFAULT NULL,
  MobileNumber INTEGER DEFAULT NULL,
  Email TEXT DEFAULT NULL,
  Password TEXT DEFAULT NULL,
  AdminRegdate TEXT DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO tbladmin (ID, AdminName, UserName, MobileNumber, Email, Password, AdminRegdate) VALUES
(1, 'Batang Pogi', 'admin', 8765398765, 'batangpogi@gmail.com', '21232f297a57a5a743894a0e4a801fc3', '2019-03-10 18:30:00');

CREATE TABLE IF NOT EXISTS tbldirectory (
  ID INTEGER PRIMARY KEY AUTOINCREMENT,
  FullName TEXT DEFAULT NULL,
  Profession TEXT DEFAULT NULL,
  Email TEXT NOT NULL,
  MobileNumber INTEGER DEFAULT NULL,
  Address TEXT NOT NULL,
  City TEXT NOT NULL,
  Status TEXT NOT NULL
);

INSERT OR IGNORE INTO tbldirectory (ID, FullName, Profession, Email, MobileNumber, Address, City, Status) VALUES
(1, 'Airi Satou', 'Accountant', 'airi@gmail.com', 9876509632, 'Ohkla Band Sui Niwas Jamshedpur tata,Jharkhand', 'Jamshedpur', '0'),
(2, 'Angelica Ramos', 'Chief Executive Officer (CEO)', 'angel@gmail.com', 4577890655, '78/780, A block near BHU Varanasi(UP)', 'Varanasi', '1'),
(3, 'Ashton Cox', 'Junior Technical Author', 'ashton@gmail.com', 4577890690, '67/50, Govind Nagar Aligarh', 'Aligarh', '0'),
(4, 'Airi Satou', 'Accountant', 'airi@gmail.com', 4577890655, '630/5670 Malvi Nagar Delhi', 'New Delhi', '1'),
(5, 'Bradley Greer', 'Software Engineer', 'bradley@gmail.com', 6787655433, 'H.No 670-A, B block Gurgaon', 'Gurgaon', '1'),
(6, 'John Mac', 'HR', 'john@gmail.com', 6877955435, 'B-3/4, Mufi Centre, Near ICICCI Bank. Indore(MP)', 'Indore', '0'),
(7, 'Caesar Vancy', 'Pre-Sales Support', 'caesar@gmail.com', 9063735686, 'Flat-34/45, Mayur Vihar 1, Delhi', 'New Delhi', '0'),
(8, 'Gunjan Misra', 'Senior Javascript Developer', 'gun@gmail.com', 5764324679, 'Gaur Apartment flat No 340, first floor Noida(NCR)', 'Noida', '0'),
(9, 'Khuhi Sinha', 'Team Leader', 'khish@gmail.com', 9807531479, 'H.No 340/45, Sharan Niwas Gurgaon(NCR)', 'gurgaon', '1'),
(10, 'Shanu Misra', 'Support Engineer', 'msira@gmail.com', 9876578965, '56/740 Mohan Niwas Aurangabad(Bihar)', 'Auragabad', '0'),
(11, 'Mohan Tiwari', 'Office Manager', 'tiwar897@gmail.com', 8098765654, 'Mohan Niwas, Cantt road', 'Kanpur', '1'),
(12, 'Sarita', 'HR Executive', 'sarita@gmail.com', 7867564645, 'gjhgjkjhuyhkjuj', 'New Delhi', '0'),
(13, 'Sarita', 'HR Executive', 'sarita@gmail.com', 7867564645, 'gjhgjkjhuyhkjuj', 'New Delhi', '1'),
(14, 'Fuji', 'CEO', 'fuji@gmail.com', 7865564534, 'hjyukliuop', 'Kannuaj', '1');
