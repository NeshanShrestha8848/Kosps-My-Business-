-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 08, 2026 at 04:07 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `furniture_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `blog_categories`
--

CREATE TABLE `blog_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_categories`
--

INSERT INTO `blog_categories` (`id`, `name`, `slug`, `description`, `created_at`) VALUES
(1, 'Buying Guides', 'buying-guides', 'Expert advice on choosing the right furniture for your home', '2026-03-06 07:04:38'),
(2, 'Care & Maintenance', 'care-maintenance', 'Tips to keep your furniture looking beautiful for years', '2026-03-06 07:04:38'),
(3, 'Design Inspiration', 'design-inspiration', 'Get inspired with beautiful home decor ideas', '2026-03-06 07:04:38'),
(4, 'Nepali Home Decor', 'nepali-decor', 'Traditional and modern Nepali home styling tips', '2026-03-06 07:04:38'),
(5, 'Furniture Trends', 'furniture-trends', 'Latest trends in furniture design and styling', '2026-03-06 07:04:38');

-- --------------------------------------------------------

--
-- Table structure for table `blog_comments`
--

CREATE TABLE `blog_comments` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `comment` text NOT NULL,
  `status` enum('pending','approved','spam') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `author` varchar(100) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `status` enum('draft','published') DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_posts`
--

INSERT INTO `blog_posts` (`id`, `category_id`, `title`, `slug`, `excerpt`, `content`, `featured_image`, `author`, `views`, `status`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Modular Kitchen Guide', 'modular-kitchen-guide', ' Transform your cooking space with our comprehensive guide to modular kitchens – from design styles and layouts to materials, budget planning, and expert tips for your dream kitchen.', '<p>The Ultimate Guide to Choosing the Perfect Modular Kitchen</p>\r\n<p>The kitchen is the heart of every home. It\'s where meals are prepared, conversations flow, and memories are made. A modular kitchen offers the perfect blend of functionality, style, and efficiency. This comprehensive guide will walk you through everything you need to know about designing and choosing the perfect modular kitchen for your home.</p>\r\n<p>What is a Modular Kitchen?</p>\r\n<p>A modular kitchen consists of pre-made cabinet modules (units) that are assembled to create a complete kitchen. Unlike traditional kitchens that are built on-site, modular kitchens are manufactured in factories and installed at your home. This approach offers numerous benefits:</p>\r\n<p>- Faster installation (typically 2-3 weeks)<br>- Consistent quality and finish<br>- Flexibility to reconfigure or expand<br>- Easy maintenance and replacement<br>- Modern designs and finishes<br>- Optimized storage solutions</p>\r\n<p>1. Choose the Right Layout</p>\r\n<p>The layout of your modular kitchen depends on your space, cooking habits, and workflow. The classic \"work triangle\" concept (optimal distance between sink, stove, and refrigerator) should guide your choice.</p>\r\n<p>L-Shaped Kitchen</p>\r\n<p>Best for: Medium to large spaces, corner rooms<br>Advantages:<br>- Efficient work triangle<br>- Natural traffic flow<br>- Can accommodate an island<br>- Plenty of counter space</p>\r\n<p>Ideal dimensions: Minimum 12 ft x 10 ft</p>\r\n<p>U-Shaped Kitchen</p>\r\n<p>Best for: Larger spaces, serious home cooks<br>Advantages:<br>- Maximum storage and counter space<br>- Efficient work triangle<br>- Multiple work zones<br>- Great for multiple cooks</p>\r\n<p>Ideal dimensions: Minimum 10 ft x 10 ft</p>\r\n<p>Parallel Kitchen (Galley)</p>\r\n<p>Best for: Narrow spaces, efficient workflows<br>Advantages:<br>- Extremely efficient work triangle<br>- Compact design<br>- Easy to clean<br>- Good for small families</p>\r\n<p>Ideal dimensions: Minimum 8 ft x 10 ft</p>\r\n<p>Straight Kitchen (One-Wall)</p>\r\n<p>Best for: Small apartments, studio flats<br>Advantages:<br>- Space-saving design<br>- Lower cost<br>- Simple and clean look<br>- Easy installation</p>\r\n<p>Ideal dimensions: Minimum 5 ft x 10 ft</p>\r\n<p>Island Kitchen</p>\r\n<p>Best for: Large, open-plan spaces<br>Advantages:<br>- Additional workspace<br>- Seating and dining option<br>- Social cooking experience<br>- Storage underneath<br>- Room divider</p>\r\n<p>Ideal dimensions: Minimum 15 ft x 15 ft</p>\r\n<p>2. Select Your Modular Kitchen Style</p>\r\n<p>The style of your kitchen sets the tone for your entire home. Choose a style that complements your overall interior design.</p>\r\n<p>Modern Kitchen</p>\r\n<p>Characteristics:<br>- Clean lines and minimalist design<br>- Glossy finishes<br>- Handleless cabinets<br>- Integrated appliances<br>- Neutral colors with bold accents<br>- LED lighting</p>\r\n<p>Materials: High-gloss acrylic, glass, stainless steel</p>\r\n<p>Contemporary Kitchen</p>\r\n<p>Characteristics:<br>- Current trends and styles<br>- Mix of materials<br>- Bold colors and patterns<br>- Open shelving<br>- Statement lighting<br>- Eco-friendly materials</p>\r\n<p>Materials: Wood veneer, matte laminates, concrete</p>\r\n<p>Traditional Kitchen</p>\r\n<p>Characteristics:<br>- Classic, timeless design<br>- Ornate details and moldings<br>- Warm wood tones<br>- Glass-front cabinets<br>- Decorative hardware<br>- Farmhouse sinks</p>\r\n<p>Materials: Solid wood, plywood, granite</p>\r\n<p>Transitional Kitchen</p>\r\n<p>Characteristics:<br>- Blend of traditional and modern<br>- Simple lines with classic touches<br>- Neutral color palette<br>- Mix of materials<br>- Understated elegance<br>- Functional design</p>\r\n<p>Materials: Wood and laminate combination, quartz</p>\r\n<p>Industrial Kitchen</p>\r\n<p>Characteristics:<br>- Raw, unfinished look<br>- Exposed brick or concrete<br>- Open shelving<br>- Metal accents<br>- Utilitarian fixtures<br>- Neutral, moody colors</p>\r\n<p>Materials: Stainless steel, concrete, reclaimed wood</p>\r\n<p>Scandinavian Kitchen</p>\r\n<p>Characteristics:<br>- Light, bright, and airy<br>- White or light wood cabinets<br>- Simple, functional design<br>- Natural materials<br>- Minimalist accessories<br>- Abundant natural light</p>\r\n<p>Materials: Light wood, white laminates, matte finishes</p>\r\n<p>3. Choose Cabinet Materials</p>\r\n<p>The material of your cabinets determines durability, appearance, and maintenance requirements.</p>\r\n<p>Plywood</p>\r\n<p>Pros:<br>- Highly durable and strong<br>- Water-resistant<br>- Holds screws well<br>- Long-lasting<br>- Good for heavy usage</p>\r\n<p>Cons:<br>- More expensive than MDF<br>- Heavier weight</p>\r\n<p>Best for: Base cabinets, heavy-use areas</p>\r\n<p>Marine Plywood</p>\r\n<p>Pros:<br>- Excellent water resistance<br>- Very durable<br>- Termite-proof<br>- Longest lifespan<br>- Premium quality</p>\r\n<p>Cons:<br>- Most expensive option<br>- Heavy weight</p>\r\n<p>Best for: Kitchen near washing areas, humid climates</p>\r\n<p>Medium Density Fiberboard (MDF)</p>\r\n<p>Pros:<br>- Smooth surface<br>- Uniform density<br>- Takes paint well<br>- Affordable<br>- Good for painted finishes</p>\r\n<p>Cons:<br>- Not water-resistant<br>- Can swell if wet<br>- Less durable than plywood</p>\r\n<p>Best for: Upper cabinets, decorative elements</p>\r\n<p>High-Density Fiberboard (HDF)</p>\r\n<p>Pros:<br>- Denser and stronger than MDF<br>- Smooth finish<br>- Good for high-gloss finishes<br>- Affordable</p>\r\n<p>Cons:<br>- Not waterproof<br>- Heavy<br>- Can sag over time</p>\r\n<p>Best for: Cabinet doors, panels</p>\r\n<p>Particle Board</p>\r\n<p>Pros:<br>- Most affordable option<br>- Lightweight<br>- Easy to cut and install</p>\r\n<p>Cons:<br>- Least durable<br>- Not water-resistant<br>- Poor screw holding<br>- Short lifespan</p>\r\n<p>Best for: Temporary solutions, budget projects</p>\r\n<p>4. Select Cabinet Finishes</p>\r\n<p>The finish determines the look and feel of your kitchen.</p>\r\n<p>Laminate Finishes</p>\r\n<p>- Glossy laminate: Modern, reflective, easy to clean, shows fingerprints<br>- Matte laminate: Elegant, hides smudges, soft appearance<br>- Texture laminate: Adds dimension, hides scratches, unique look<br>- Acrylic laminate: High-gloss, premium look, durable</p>\r\n<p>Wood Veneer</p>\r\n<p>- Natural wood look, warm appearance, requires maintenance, premium option<br>- Available in oak, walnut, teak, maple, and more</p>\r\n<p>Paint</p>\r\n<p>- Custom colors, smooth finish, can chip over time, requires touch-ups<br>- Best for traditional and modern styles</p>\r\n<p>Thermofoil</p>\r\n<p>- Vinyl wrapped around MDF, seamless look, affordable, can peel in heat<br>- Good for budget projects</p>\r\n<p>5. Choose Countertop Materials</p>\r\n<p>The countertop is one of the most used surfaces in your kitchen.</p>\r\n<p>Granite</p>\r\n<p>Pros:<br>- Natural stone<br>- Extremely durable<br>- Heat-resistant<br>- Scratch-resistant<br>- Unique patterns<br>- Increases home value</p>\r\n<p>Cons:<br>- Expensive<br>- Requires sealing<br>- Heavy<br>- Limited color options</p>\r\n<p>Price range: NPR 5,000-15,000 per square foot</p>\r\n<p>Quartz (Engineered Stone)</p>\r\n<p>Pros:<br>- Non-porous<br>- Stain-resistant<br>- No sealing required<br>- Consistent patterns<br>- Wide color range<br>- Durable</p>\r\n<p>Cons:<br>- Expensive<br>- Not heat-proof<br>- Visible seams</p>\r\n<p>Price range: NPR 4,000-12,000 per square foot</p>\r\n<p>Marble</p>\r\n<p>Pros:<br>- Elegant and luxurious<br>- Natural beauty<br>- Heat-resistant<br>- Timeless appeal</p>\r\n<p>Cons:<br>- Expensive<br>- Porous (stains easily)<br>- Requires sealing<br>- Scratches easily<br>- High maintenance</p>\r\n<p>Price range: NPR 6,000-20,000 per square foot</p>\r\n<p>Solid Surface (Corian, etc.)</p>\r\n<p>Pros:<br>- Seamless installation<br>- Non-porous<br>- Easy to repair<br>- Wide color range<br>- Can integrate sinks</p>\r\n<p>Cons:<br>- Can scratch<br>- Not heat-proof<br>- Can crack<br>- Moderate cost</p>\r\n<p>Price range: NPR 3,000-8,000 per square foot</p>\r\n<p>Laminate</p>\r\n<p>Pros:<br>- Affordable<br>- Wide range of colors/patterns<br>- Easy to clean<br>- Lightweight</p>\r\n<p>Cons:<br>- Not heat-resistant<br>- Can chip<br>- Seams visible<br>- Less durable</p>\r\n<p>Price range: NPR 500-2,000 per square foot</p>\r\n<p>Stainless Steel</p>\r\n<p>Pros:<br>- Professional look<br>- Heat-resistant<br>- Hygienic<br>- Durable<br>- Easy to clean</p>\r\n<p>Cons:<br>- Shows fingerprints<br>- Can scratch<br>- Noisy<br>- Industrial look</p>\r\n<p>Price range: NPR 3,000-7,000 per square foot</p>\r\n<p>6. Plan Your Storage Solutions</p>\r\n<p>Modular kitchens excel at storage optimization. Consider these options:</p>\r\n<p>Base Cabinet Storage</p>\r\n<p>- Drawers with organizers: For utensils, cutlery, and tools<br>- Pull-out trays: Easy access to pots and pans<br>- Corner solutions: Magic corners, lazy Susans for awkward spaces<br>- Waste bins: Integrated recycling and waste management<br>- Tray dividers: Vertical storage for baking sheets</p>\r\n<p>Upper Cabinet Storage</p>\r\n<p>- Adjustable shelves: Flexible storage for different items<br>- Glass fronts: Display beautiful dinnerware<br>- Lift-up doors: Easy access, no swinging doors<br>- Under-cabinet lighting: Illuminate work surfaces<br>- Spice racks: Mounted inside doors for easy access</p>\r\n<p>Tall Cabinet Storage</p>\r\n<p>- Pantry units: Pull-out shelves for dry goods<br>- Oven housing: Integrated appliance placement<br>- Broom cabinets: Tall, narrow storage for cleaning tools<br>- Wine racks: Integrated bottle storage</p>\r\n<p>Specialized Storage</p>\r\n<p>- Cutlery inserts: Organized knife and utensil storage<br>- Plate racks: Vertical plate storage<br>- Tray dividers: For baking sheets and cutting boards<br>- Bottle pull-outs: For oils, vinegars, and condiments<br>- Appliance garages: Hide small appliances when not in use</p>\r\n<p>7. Select Your Appliances</p>\r\n<p>Choose appliances that fit your cooking style and kitchen layout.</p>\r\n<p>Cooking Appliances</p>\r\n<p>- Hob: Gas, induction, or combination (4-5 burners standard)<br>- Chimney: Essential for Indian/Nepali cooking (minimum 1200 m&sup3;/hr suction)<br>- Oven: Microwave, OTG, or convection microwave<br>- Built-in oven: For serious bakers and cooks</p>\r\n<p>Refrigeration</p>\r\n<p>- Refrigerator: Single door, double door, or side-by-side<br>- Built-in refrigerator: Seamless integration with cabinetry<br>- Wine cooler: For wine enthusiasts</p>\r\n<p>Dishwashing</p>\r\n<p>- Dishwasher: Built-in or freestanding (6-14 place settings)<br>- Kitchen sink: Single bowl, double bowl, or farmhouse style<br>- Faucet: Standard, pull-out, or sensor-activated</p>\r\n<p>Small Appliances</p>\r\n<p>- Mixer grinder: Essential for Indian cooking<br>- Food processor: For chopping and mixing<br>- Electric kettle: For hot water<br>- Coffee maker: For coffee lovers<br>- Toaster: For quick breakfasts</p>\r\n<p>8. Choose Your Sink and Faucet</p>\r\n<p>Sink Materials</p>\r\n<p>- Stainless steel: Durable, affordable, easy to clean<br>- Granite composite: Scratch-resistant, stylish, durable<br>- Ceramic: Classic look, easy to clean, can chip<br>- Copper: Unique look, antimicrobial, requires maintenance</p>\r\n<p>Sink Styles</p>\r\n<p>- Single bowl: Large space for washing big pots<br>- Double bowl: Separate washing and rinsing areas<br>- Farmhouse: Deep, apron-front, traditional look<br>- Undermount: Seamless with countertop, easy cleaning<br>- Top-mount: Easy installation, visible rim</p>\r\n<p>Faucet Types</p>\r\n<p>- Standard: Simple, affordable<br>- Pull-out: Flexible spray head, easy cleaning<br>- Pull-down: Similar to pull-out, different style<br>- Touchless: Sensor-activated, hygienic<br>- Commercial-style: Professional look, high-arc</p>\r\n<p>9. Plan Your Lighting</p>\r\n<p>Good lighting is essential in a kitchen.</p>\r\n<p>Ambient Lighting</p>\r\n<p>- Ceiling lights: Even illumination throughout<br>- Recessed lights: Clean, modern look<br>- Track lighting: Directional, flexible</p>\r\n<p>Task Lighting</p>\r\n<p>- Under-cabinet lights: Illuminate countertops<br>- Pendant lights: Over island or dining area<br>- Strip lights: Inside glass cabinets</p>\r\n<p>Accent Lighting</p>\r\n<p>- Toe-kick lights: Night lighting, ambiance<br>- Cabinet interior lights: Display beautiful items<br>- Decorative fixtures: Statement pieces</p>\r\n<p>10. Consider Your Budget</p>\r\n<p>Modular kitchen costs vary widely based on size, materials, and features.</p>\r\n<p>Budget Category (NPR 1,00,000 - 2,50,000)</p>\r\n<p>- Particle board or basic plywood cabinets<br>- Laminate finishes<br>- Laminate countertop<br>- Basic hardware<br>- Standard appliances<br>- Simple layout (straight or L-shaped)</p>\r\n<p>Mid-Range Category (NPR 2,50,000 - 5,00,000)</p>\r\n<p>- Good quality plywood cabinets<br>- Mix of laminate and wood veneer<br>- Granite or quartz countertop<br>- Soft-close hardware<br>- Better appliances<br>- Customized storage solutions</p>\r\n<p>Premium Category (NPR 5,00,000 - 10,00,000+)</p>\r\n<p>- Marine plywood or premium plywood<br>- High-gloss acrylic or wood veneer<br>- Premium quartz or marble countertop<br>- Full-extension soft-close drawers<br>- Built-in appliances<br>- Island or U-shaped layout<br>- Specialized storage<br>- Professional design consultation</p>\r\n<p>11. Work with a Professional Designer</p>\r\n<p>A professional kitchen designer can help you:</p>\r\n<p>- Assess your space and needs<br>- Create optimal layouts<br>- Select appropriate materials<br>- Plan efficient storage<br>- Coordinate with contractors<br>- Avoid costly mistakes<br>- Achieve your dream kitchen</p>\r\n<p>12. Questions to Ask Your Modular Kitchen Provider</p>\r\n<p>- What materials do you use for cabinets?<br>- What is the warranty period?<br>- Do you provide installation services?<br>- How long does installation take?<br>- Can I see previous projects?<br>- What is included in the quote?<br>- Do you offer after-sales service?<br>- What maintenance is required?<br>- Can I make changes later?<br>- What is the payment schedule?</p>\r\n<p>13. Maintenance Tips for Your Modular Kitchen</p>\r\n<p>- Clean spills immediately<br>- Wipe cabinets with damp cloth (not wet)<br>- Use appropriate cleaners for different materials<br>- Avoid harsh chemicals and abrasives<br>- Check and tighten hardware periodically<br>- Lubricate drawer slides and hinges<br>- Keep away from direct heat sources<br>- Ensure proper ventilation while cooking<br>- Schedule professional maintenance annually</p>\r\n<p>Conclusion</p>\r\n<p>A modular kitchen is a significant investment that will serve you for years. Take your time to research, plan, and choose options that match your needs, style, and budget. Visit our showroom to see different styles and materials in person. Our experienced designers can guide you through every step of creating your dream kitchen.</p>\r\n<p>At Kathmandu Om Shree, we offer complete modular kitchen solutions &ndash; from design consultation to installation and after-sales service. Contact us today to start your kitchen transformation journey!</p>\r\n<p>Ready to design your dream kitchen? Visit our showroom or call us for a free consultation.</p>', 'blog_1772784877_69aa8cedc65c1.png', 'Admin', 4, 'published', '2026-03-06 13:56:35', '2026-03-06 08:11:35', '2026-03-06 08:42:53'),
(2, 1, 'Computer Tables Guide', 'computer-tables-guide', ' Whether you\'re working from home, gaming, or studying, the right computer table can transform your productivity. This comprehensive guide covers sizes, materials, ergonomics, and features to help you make the best choice.', '<p>The Ultimate Guide to Choosing the Perfect Computer Table for Your Home Office</p>\r\n<p>In today\'s digital age, a computer table is more than just a piece of furniture &ndash; it\'s your command center. Whether you\'re working from home, gaming, studying, or managing your household finances, the right computer table can significantly impact your comfort, productivity, and even your health.</p>\r\n<p>This comprehensive guide will walk you through everything you need to know to choose the perfect computer table for your needs.</p>\r\n<p>Why Your Computer Table Matters</p>\r\n<p>Before diving into the specifics, it\'s important to understand why investing in a quality computer table is crucial:</p>\r\n<p>- Ergonomics: A properly designed table promotes good posture and reduces strain on your neck, back, and wrists<br>- Productivity: An organized workspace with adequate surface area helps you work efficiently<br>- Health: Correct desk height and setup can prevent long-term health issues like carpal tunnel syndrome and back pain<br>- Organization: Built-in storage solutions keep your workspace tidy and clutter-free<br>- Aesthetics: A well-chosen table enhances the look of your room</p>\r\n<p>1. Determine Your Primary Use</p>\r\n<p>The first step in choosing a computer table is understanding how you\'ll use it:</p>\r\n<p>For Work from Home</p>\r\n<p>If you spend 8+ hours daily at your desk, prioritize:<br>- Ergonomic design with proper height<br>- Ample surface area for multiple monitors<br>- Cable management systems<br>- Comfortable keyboard tray<br>- Space for documents and office supplies</p>\r\n<p>For Gaming</p>\r\n<p>Gamers have specific needs:<br>- Large surface for multiple monitors<br>- Sturdy construction for intense gaming sessions<br>- Cable management for gaming peripherals<br>- Headphone hook and controller storage<br>- RGB lighting compatibility (optional)<br>- Mouse pad surface or space for large mouse pad</p>\r\n<p>For Students</p>\r\n<p>Students need a versatile workspace:<br>- Enough space for laptop and textbooks<br>- Storage for stationery and study materials<br>- Bookshelf or hutch for reference books<br>- Affordable price point<br>- Compact size for dorm rooms or small apartments</p>\r\n<p>For General Home Use</p>\r\n<p>For casual browsing, email, and basic tasks:<br>- Simple design that fits your decor<br>- Adequate space for basic setup<br>- Some storage for printer and supplies<br>- Budget-friendly option</p>\r\n<p>2. Choose the Right Size</p>\r\n<p>The size of your computer table depends on your available space and equipment.</p>\r\n<p>Standard Sizes</p>\r\n<p>- Small (90-100 cm width): Ideal for laptops, small spaces, apartments<br>- Medium (120-140 cm width): Suitable for single monitor setup with some workspace<br>- Large (150-180 cm width): Perfect for dual monitors or gaming setup<br>- Extra Large (180+ cm width): For triple monitors, multiple devices, or shared workspace</p>\r\n<p>Depth Considerations</p>\r\n<p>- Standard depth: 60 cm &ndash; adequate for most monitors and keyboards<br>- Deep desks: 70-80 cm &ndash; for larger monitors or those who prefer more distance from screen<br>- Shallow desks: 45-50 cm &ndash; for laptops only or very small spaces</p>\r\n<p>Height Considerations</p>\r\n<p>- Standard desk height: 73-75 cm &ndash; works for most people of average height<br>- Adjustable height: 65-85 cm &ndash; allows you to switch between sitting and standing<br>- Consider your own height: Taller people may need a higher desk or risers</p>\r\n<p>Space Planning Tips</p>\r\n<p>- Measure your room carefully before purchasing<br>- Leave at least 60-70 cm behind the chair for movement<br>- Consider door swings and traffic flow<br>- Account for other furniture in the room<br>- Think about future needs &ndash; will you add more equipment later?</p>\r\n<p>3. Select the Right Material</p>\r\n<p>The material affects durability, appearance, and price.</p>\r\n<p>Engineered Wood (Particle Board / MDF)</p>\r\n<p>Pros:<br>- Affordable<br>- Smooth finish<br>- Available in many colors and styles<br>- Lightweight<br>- Easy to clean</p>\r\n<p>Cons:<br>- Less durable than solid wood<br>- Can sag over time with heavy weight<br>- Not water-resistant<br>- May chip or scratch easily</p>\r\n<p>Best for: Budget setups, students, temporary arrangements</p>\r\n<p>Plywood</p>\r\n<p>Pros:<br>- Stronger than particle board<br>- Good weight capacity<br>- More durable<br>- Better moisture resistance<br>- Takes paint and finish well</p>\r\n<p>Cons:<br>- More expensive than particle board<br>- Heavier weight<br>- Limited design options</p>\r\n<p>Best for: Mid-range home offices, long-term use</p>\r\n<p>Solid Wood</p>\r\n<p>Pros:<br>- Extremely durable<br>- Beautiful natural appearance<br>- Can last for decades<br>- High weight capacity<br>- Can be refinished<br>- Premium look and feel</p>\r\n<p>Cons:<br>- Expensive<br>- Heavy<br>- Requires maintenance<br>- Can be affected by humidity<br>- Limited modern designs</p>\r\n<p>Best for: Premium home offices, executive offices, long-term investment</p>\r\n<p>Metal (Steel / Aluminum)</p>\r\n<p>Pros:<br>- Very sturdy and durable<br>- Modern industrial look<br>- High weight capacity<br>- Often adjustable<br>- Easy to clean<br>- Often includes cable management</p>\r\n<p>Cons:<br>- Can feel cold<br>- May scratch floors<br>- Limited warmth<br>- Can be noisy</p>\r\n<p>Best for: Modern setups, gaming stations, industrial decor</p>\r\n<p>Glass</p>\r\n<p>Pros:<br>- Modern, sleek appearance<br>- Easy to clean<br>- Makes room feel larger<br>- Reflective surface<br>- Scratch-resistant (tempered glass)</p>\r\n<p>Cons:<br>- Shows fingerprints and smudges<br>- Can be cold<br>- May crack if hit hard<br>- Limited weight capacity<br>- Can be reflective (glare)</p>\r\n<p>Best for: Modern minimalist offices, reception areas</p>\r\n<p>4. Consider the Style</p>\r\n<p>Your computer table should complement your room\'s decor.</p>\r\n<p>Modern</p>\r\n<p>- Clean lines, minimalist design<br>- Often in white, black, or light wood<br>- May include metal legs<br>- Cable management features<br>- Sleek, uncluttered look</p>\r\n<p>Traditional</p>\r\n<p>- Classic designs with detailing<br>- Rich wood tones (cherry, mahogany, oak)<br>- Roll-top or drop-front options<br>- Often includes drawers and cabinets<br>- Warm, timeless appearance</p>\r\n<p>Industrial</p>\r\n<p>- Metal frames with wood tops<br>- Exposed hardware<br>- Pipe legs or frames<br>- Raw, unfinished look<br>- Rugged and durable</p>\r\n<p>Scandinavian</p>\r\n<p>- Light wood (pine, birch, oak)<br>- Simple, functional design<br>- Clean white or natural finishes<br>- Tapered legs<br>- Airy, bright appearance</p>\r\n<p>Minimalist</p>\r\n<p>- Simple geometric shapes<br>- No unnecessary details<br>- Often in white or black<br>- Hidden storage<br>- Focus on function</p>\r\n<p>5. Essential Features to Consider</p>\r\n<p>Cable Management</p>\r\n<p>A cluttered desk with visible cables is distracting and unsightly. Look for:</p>\r\n<p>- Cable grommets (holes) to route cables through<br>- Under-desk cable trays<br>- Built-in cable channels<br>- Power grommets with built-in outlets</p>\r\n<p>Storage Options</p>\r\n<p>Consider what you need to store:</p>\r\n<p>- Drawers for stationery and supplies<br>- CPU holder to keep tower off the floor<br>- Keyboard tray for ergonomic typing<br>- Shelves or hutch for books and decor<br>- File drawer for documents</p>\r\n<p>Adjustability</p>\r\n<p>For maximum comfort, consider:</p>\r\n<p>- Adjustable height desks (sit-stand)<br>- Adjustable keyboard trays<br>- Tilt-adjustable surfaces<br>- Monitor arms (separate purchase)</p>\r\n<p>Ergonomic Features</p>\r\n<p>Proper ergonomics prevent strain and injury:</p>\r\n<p>- Correct desk height (elbows at 90 degrees when typing)<br>- Adequate leg room<br>- Rounded edges to prevent pressure on wrists<br>- Space for ergonomic chair<br>- Monitor at eye level (may require monitor arm)</p>\r\n<p>6. Specialized Computer Tables</p>\r\n<p>Gaming Desks</p>\r\n<p>Gaming desks have unique features:</p>\r\n<p>- Large surface area for multiple monitors<br>- Heavy-duty construction for intense use<br>- Cable management for gaming peripherals<br>- Headphone hooks<br>- Cup holders (sometimes)<br>- RGB lighting channels<br>- Mouse pad surface</p>\r\n<p>Corner Desks</p>\r\n<p>Perfect for maximizing corner spaces:</p>\r\n<p>- L-shaped design<br>- Ample surface area<br>- Good for dual workstations<br>- Can separate work and play areas<br>- Often includes storage in the corner</p>\r\n<p>Standing Desks</p>\r\n<p>Increasingly popular for health benefits:</p>\r\n<p>- Electric or manual height adjustment<br>- Programmable height presets<br>- Sturdy construction for stability at all heights<br>- Can alternate between sitting and standing<br>- Improves posture and circulation</p>\r\n<p>Wall-Mounted Desks</p>\r\n<p>Space-saving solutions:</p>\r\n<p>- Mounted directly to wall<br>- Folding options available<br>- No legs means easier cleaning<br>- Modern, floating appearance<br>- Ideal for very small spaces</p>\r\n<p>Compact Desks</p>\r\n<p>For small apartments and dorm rooms:</p>\r\n<p>- Smaller footprint<br>- Often includes shelving above<br>- Drop-leaf or folding options<br>- Multifunctional designs<br>- Easy to move</p>\r\n<p>7. Budget Considerations</p>\r\n<p>Computer table prices vary widely based on size, material, and features.</p>\r\n<p>Budget Category (NPR 5,000 - 15,000)</p>\r\n<p>- Particle board or basic MDF construction<br>- Simple designs<br>- Limited features<br>- Basic assembly required<br>- Good for students and temporary setups</p>\r\n<p>Mid-Range Category (NPR 15,000 - 40,000)</p>\r\n<p>- Better quality materials (plywood, better MDF)<br>- More design options<br>- Some storage features<br>- Better finish and durability<br>- May include cable management</p>\r\n<p>Premium Category (NPR 40,000 - 100,000+)</p>\r\n<p>- Solid wood or high-quality engineered wood<br>- Premium finishes<br>- Advanced features (electric standing, etc.)<br>- Excellent build quality<br>- Long-term investment<br>- Designer styles</p>\r\n<p>8. Ergonomics: Getting It Right</p>\r\n<p>The right computer table is essential for proper ergonomics. Here\'s what to look for:</p>\r\n<p>Desk Height</p>\r\n<p>- Standard desks are 73-75 cm high<br>- Your elbows should be at 90 degrees when typing<br>- Feet should rest flat on the floor<br>- Thighs should be parallel to the floor</p>\r\n<p>Monitor Position</p>\r\n<p>- Top of screen at or slightly below eye level<br>- Arm\'s length distance from eyes<br>- Multiple monitors should be at same height<br>- Primary monitor directly in front</p>\r\n<p>Keyboard and Mouse</p>\r\n<p>- Keyboard at elbow height<br>- Wrists straight when typing<br>- Mouse at same level as keyboard<br>- Adequate space for mouse movement</p>\r\n<p>Leg Room</p>\r\n<p>- At least 60 cm width for legs<br>- Enough depth to stretch legs<br>- No crossbars that restrict leg movement<br>- Room for ergonomic chair to slide under</p>\r\n<p>9. Measure Your Space</p>\r\n<p>Before buying, measure carefully:</p>\r\n<p>- Width: Measure the available wall space<br>- Depth: Consider how much room you have<br>- Height: Ensure it fits under windows or shelves<br>- Door clearance: Will it fit through doorways?<br>- Staircase: Can it be carried upstairs?</p>\r\n<p>Also consider:</p>\r\n<p>- Window placement (glare on screen)<br>- Electrical outlet locations<br>- Internet connection points<br>- Traffic flow around the desk</p>\r\n<p>10. Assembly and Installation</p>\r\n<p>Consider these practical factors:</p>\r\n<p>- Does it require assembly? (most do)<br>- How difficult is the assembly?<br>- Are tools included?<br>- Can you assemble it yourself or need help?<br>- Is professional installation available?</p>\r\n<p>For complex desks (especially standing desks), professional assembly may be worth the cost.</p>\r\n<p>11. Questions to Ask Before Buying</p>\r\n<p>- What material is used?<br>- What is the weight capacity?<br>- Is it stable on carpet/hard floors?<br>- Does it include cable management?<br>- What is the warranty?<br>- Can I see it in person?<br>- What do reviews say?<br>- Is it adjustable?<br>- How easy is assembly?<br>- Can I return it if it doesn\'t work?</p>\r\n<p>12. Maintenance Tips</p>\r\n<p>To keep your computer table looking good:</p>\r\n<p>- Dust regularly with soft cloth<br>- Clean spills immediately<br>- Use coasters for drinks<br>- Avoid direct sunlight (can fade finishes)<br>- Tighten screws periodically<br>- Use felt pads under heavy items<br>- Don\'t overload drawers or shelves</p>\r\n<p>13. Setting Up Your Workspace</p>\r\n<p>Once you have your table, set it up for success:</p>\r\n<p>- Position perpendicular to windows to avoid glare<br>- Use monitor arms for flexibility<br>- Invest in an ergonomic chair<br>- Add task lighting if needed<br>- Organize cables with ties and sleeves<br>- Personalize with plants or decor<br>- Keep frequently used items within reach</p>\r\n<p>Conclusion</p>\r\n<p>Choosing the right computer table is a personal decision that depends on your specific needs, space, and budget. Take your time to consider how you\'ll use the desk, what equipment you have, and how it fits in your room.</p>\r\n<p>Remember that a good computer table is an investment in your comfort, health, and productivity. Whether you\'re working from home, gaming, or studying, the right desk can make all the difference.</p>\r\n<p>At Kathmandu Om Shree, we offer a wide range of computer tables to suit every need and budget. From compact student desks to premium gaming stations and ergonomic standing desks, we have something for everyone.</p>\r\n<p>Visit our showroom to see our collection in person and find the perfect computer table for your home office.</p>\r\n<p>Popular Computer Table Styles at Kathmandu Om Shree</p>\r\n<p>1. Executive Computer Tables: Spacious, premium wood finishes, ideal for home offices<br>2. Gaming Desks: Large surfaces, sturdy construction, cable management<br>3. Compact Study Tables: Perfect for students and small spaces<br>4. Corner Computer Desks: Maximize corner spaces efficiently<br>5. Standing Desks: Electric height adjustment for health-conscious users<br>6. Modern Minimalist Desks: Clean lines, metal legs, contemporary design</p>\r\n<p>Accessories to Complete Your Setup</p>\r\n<p>- Ergonomic office chairs<br>- Monitor arms and stands<br>- Cable management solutions<br>- Desk organizers<br>- Task lighting<br>- Foot rests<br>- Wrist rests</p>\r\n<p>Ready to find your perfect computer table? Visit Kathmandu Om Shree today or browse our online collection. Our experts can help you choose the right desk for your needs and budget.</p>\r\n<p>Remember: The right computer table isn\'t just furniture &ndash; it\'s where your productivity happens!</p>', 'blog_1772785115_69aa8ddbde2f3.jpg', 'Admin', 0, 'published', '2026-03-06 14:27:36', '2026-03-06 08:18:35', '2026-03-06 08:42:36');

-- --------------------------------------------------------

--
-- Table structure for table `blog_post_tags`
--

CREATE TABLE `blog_post_tags` (
  `post_id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_post_tags`
--

INSERT INTO `blog_post_tags` (`post_id`, `tag_id`) VALUES
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(2, 7),
(2, 14),
(2, 15),
(2, 16),
(2, 17),
(2, 18);

-- --------------------------------------------------------

--
-- Table structure for table `blog_tags`
--

CREATE TABLE `blog_tags` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_tags`
--

INSERT INTO `blog_tags` (`id`, `name`, `slug`) VALUES
(1, 'sofa', 'sofa'),
(2, 'wooden furniture', 'wooden-furniture'),
(3, 'small space', 'small-space'),
(4, 'bedroom', 'bedroom'),
(5, 'living room', 'living-room'),
(6, 'dining', 'dining'),
(7, 'office', 'office'),
(8, 'nepali', 'nepali'),
(9, 'Kidchen', 'kidchen'),
(10, 'modular-kitchen', 'modular-kitchen'),
(11, 'buying-guides', 'buying-guides'),
(12, 'modern', 'modern'),
(13, 'budget-friendly', 'budget-friendly'),
(14, 'computer-table', 'computer-table'),
(15, 'gaming', 'gaming'),
(16, 'study', 'study'),
(17, 'furniture', 'furniture'),
(18, 'home-office', 'home-office');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `added_date`) VALUES
(2, 5, 10, 1, '2026-03-06 06:39:54'),
(3, 2, 6, 1, '2026-03-06 08:44:04'),
(4, 2, 10, 1, '2026-03-06 08:51:09');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) DEFAULT 0.00,
  `max_discount_amount` decimal(10,2) DEFAULT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `usage_per_user` int(11) DEFAULT 1,
  `applies_to` enum('all','category','product') DEFAULT 'all',
  `applies_to_id` int(11) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usage`
--

CREATE TABLE `coupon_usage` (
  `id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `used_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `custom_orders`
--

CREATE TABLE `custom_orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `furniture_type` varchar(100) NOT NULL,
  `material` varchar(255) DEFAULT NULL,
  `dimensions` varchar(100) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `finish` varchar(50) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `description` text NOT NULL,
  `reference_images` text DEFAULT NULL,
  `reference_image` varchar(255) DEFAULT NULL,
  `budget` decimal(10,2) DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `special_instructions` text DEFAULT NULL,
  `status` enum('pending','contacted','quoted','approved','in_production','completed','cancelled','cancelled_by_user') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `custom_orders`
--

INSERT INTO `custom_orders` (`id`, `user_id`, `order_number`, `furniture_type`, `material`, `dimensions`, `color`, `finish`, `quantity`, `description`, `reference_images`, `reference_image`, `budget`, `delivery_date`, `special_instructions`, `status`, `admin_notes`, `created_at`, `updated_at`) VALUES
(2, 5, 'CUST-20260306-3213', 'bed', 'ply', '6 x 5', '', 'glossy', 1, 'efefd', '', NULL, 30000.00, '2026-03-31', 'erferf', 'completed', '\n[2026-03-06 06:56:18] Admin: wdwcdwcdw', '2026-03-06 05:42:20', '2026-03-06 06:02:36');

-- --------------------------------------------------------

--
-- Table structure for table `email_notifications`
--

CREATE TABLE `email_notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','sent','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offers`
--

CREATE TABLE `offers` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `banner_image` varchar(255) DEFAULT NULL,
  `discount_type` enum('percentage','fixed') DEFAULT 'percentage',
  `discount_value` decimal(10,2) DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `position` enum('home_top','home_middle','home_bottom','sidebar') DEFAULT 'home_middle',
  `status` enum('active','inactive') DEFAULT 'active',
  `bg_color` varchar(20) DEFAULT '#c9a96b',
  `bg_color_dark` varchar(20) DEFAULT '#b89456',
  `link_url` varchar(255) DEFAULT NULL,
  `btn_text` varchar(50) DEFAULT 'Shop Now',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `offers`
--

INSERT INTO `offers` (`id`, `title`, `description`, `banner_image`, `discount_type`, `discount_value`, `coupon_code`, `start_date`, `end_date`, `position`, `status`, `bg_color`, `bg_color_dark`, `link_url`, `btn_text`, `created_at`, `updated_at`) VALUES
(2, 'Best Offer', 'cdscdsc', 'offer_1772778501_69aa7405983f5.png', 'percentage', 12.00, NULL, '2026-03-06 12:05:00', '2026-04-06 12:05:00', 'home_top', 'active', '#c9a96b', '#875603', '', 'Claim', '2026-03-06 06:21:05', '2026-03-06 06:28:21');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_number` varchar(50) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `final_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','processing','completed','cancelled') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `total_amount`, `discount_amount`, `final_amount`, `status`, `payment_method`, `coupon_code`, `order_date`) VALUES
(3, 5, 'ORD-20260305-9205', 222.00, 0.00, NULL, 'completed', 'cash', NULL, '2026-03-05 18:03:50'),
(4, 2, 'ORD-20260306-7872', 55000.00, 0.00, NULL, 'cancelled', 'cash', NULL, '2026-03-06 02:27:54');

-- --------------------------------------------------------

--
-- Stand-in structure for view `order_history`
-- (See below for the actual view)
--
CREATE TABLE `order_history` (
`order_id` int(11)
,`order_number` varchar(50)
,`user_id` int(11)
,`total_amount` decimal(10,2)
,`order_status` enum('pending','processing','completed','cancelled')
,`payment_method` varchar(50)
,`order_date` timestamp
,`product_id` int(11)
,`quantity` int(11)
,`item_price` decimal(10,2)
,`product_name` varchar(100)
,`product_image` varchar(255)
);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(3, 3, 9, 1, 222.00),
(4, 4, 8, 1, 55000.00);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`, `used`, `created_at`) VALUES
(1, 'Neshanshrestha5@gmail.com', '5684eba40dbc4d6827824fd6b27d689c6221fa0048e7be6cde190c4d1d224809', '2026-03-06 06:26:28', 0, '2026-03-06 04:26:28');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `images` text DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `category`, `category_id`, `image`, `images`, `stock`, `status`, `created_at`) VALUES
(6, 'Modern Sofa', 'Comfortable 3-seater sofa', 45000.00, 'Living Room', NULL, '1772729824_69a9b5e0515ab.jpg', '[\"1772729824_69a9b5e0515ab.jpg\"]', 10, 'active', '2026-03-05 15:11:53'),
(7, 'Dining Table', '6-seater wooden dining table', 35000.00, 'Dining', NULL, '1772729788_69a9b5bcb7dc1.jpg', '[\"1772729788_69a9b5bcb7dc1.jpg\"]', 8, 'active', '2026-03-05 15:11:53'),
(8, 'Queen Bed', 'Modern queen size bed with storage', 55000.00, 'Bedroom', NULL, '1772729774_69a9b5ae48a81.png', '[\"1772729774_69a9b5ae48a81.png\",\"1772731254_69a9bb7690876_0.png\",\"1772731254_69a9bb7690f5c_1.png\"]', 6, 'active', '2026-03-05 15:11:53'),
(9, 'Modular Kitchen', 'eferdfgvegvfegv', 222.00, 'Kitchen', NULL, NULL, '[\"1772732744_69a9c148e9f7d_0.png\"]', 1, 'active', '2026-03-05 17:44:58'),
(10, 'computer table', 'podkvpokdspvok', 25000.00, 'table', NULL, NULL, '[\"1772764247_69aa3c57ca0ef_0.jpg\",\"1772764247_69aa3c57ca616_1.jpg\",\"1772764247_69aa3c57ca930_2.jpg\",\"1772764247_69aa3c57cabfd_3.jpg\",\"1772764247_69aa3c57caed8_4.jpg\",\"1772764354_69aa3cc2cdf99_0.png\"]', 20, 'active', '2026-03-06 02:29:59');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `title` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `rating`, `title`, `comment`, `status`, `created_at`) VALUES
(1, 2, 10, 2, NULL, 'ecfvcfdvf', 'pending', '2026-03-06 04:28:59');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `site_name` varchar(255) DEFAULT 'Kathmandu Om Shree',
  `site_email` varchar(255) DEFAULT NULL,
  `site_phone` varchar(50) DEFAULT NULL,
  `site_address` text DEFAULT NULL,
  `site_logo` varchar(255) DEFAULT NULL,
  `site_favicon` varchar(255) DEFAULT NULL,
  `delivery_charge` decimal(10,2) DEFAULT 100.00,
  `free_delivery_threshold` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(10) DEFAULT 'NPR',
  `timezone` varchar(50) DEFAULT 'Asia/Kathmandu',
  `date_format` varchar(20) DEFAULT 'Y-m-d',
  `cod_enabled` tinyint(1) DEFAULT 1,
  `esewa_enabled` tinyint(1) DEFAULT 0,
  `khalti_enabled` tinyint(1) DEFAULT 0,
  `bank_enabled` tinyint(1) DEFAULT 0,
  `esewa_merchant_id` varchar(100) DEFAULT NULL,
  `khalti_merchant_id` varchar(100) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `bank_account` varchar(100) DEFAULT NULL,
  `bank_account_name` varchar(255) DEFAULT NULL,
  `free_delivery_enabled` tinyint(1) DEFAULT 1,
  `inside_valley_charge` decimal(10,2) DEFAULT 100.00,
  `outside_valley_charge` decimal(10,2) DEFAULT 300.00,
  `delivery_days_inside` int(11) DEFAULT 3,
  `delivery_days_outside` int(11) DEFAULT 7,
  `delivery_cutoff_time` time DEFAULT '14:00:00',
  `sunday_delivery` tinyint(1) DEFAULT 0,
  `smtp_host` varchar(255) DEFAULT NULL,
  `smtp_port` int(11) DEFAULT 587,
  `smtp_user` varchar(255) DEFAULT NULL,
  `smtp_pass` varchar(255) DEFAULT NULL,
  `smtp_encryption` varchar(10) DEFAULT 'tls',
  `order_email_subject` varchar(255) DEFAULT 'Your Order Confirmation',
  `order_email_template` text DEFAULT NULL,
  `tax_enabled` tinyint(1) DEFAULT 0,
  `tax_rate` decimal(5,2) DEFAULT 13.00,
  `tax_name` varchar(50) DEFAULT 'VAT',
  `tax_inclusive` tinyint(1) DEFAULT 0,
  `tax_shipping` tinyint(1) DEFAULT 0,
  `facebook_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `twitter_url` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `google_analytics` text DEFAULT NULL,
  `facebook_pixel` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `site_name`, `site_email`, `site_phone`, `site_address`, `site_logo`, `site_favicon`, `delivery_charge`, `free_delivery_threshold`, `currency`, `timezone`, `date_format`, `cod_enabled`, `esewa_enabled`, `khalti_enabled`, `bank_enabled`, `esewa_merchant_id`, `khalti_merchant_id`, `bank_name`, `bank_account`, `bank_account_name`, `free_delivery_enabled`, `inside_valley_charge`, `outside_valley_charge`, `delivery_days_inside`, `delivery_days_outside`, `delivery_cutoff_time`, `sunday_delivery`, `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass`, `smtp_encryption`, `order_email_subject`, `order_email_template`, `tax_enabled`, `tax_rate`, `tax_name`, `tax_inclusive`, `tax_shipping`, `facebook_url`, `instagram_url`, `twitter_url`, `youtube_url`, `linkedin_url`, `meta_title`, `meta_description`, `meta_keywords`, `google_analytics`, `facebook_pixel`, `created_at`, `updated_at`) VALUES
(1, 'Kathmandu Om Shree Parquet', 'kosps33@gmail.com', '9845059549', 'dharmasthali sanobaipass', 'logo_1772778577.png', 'favicon_1772780513.png', 0.00, 0.00, 'NPR', 'Asia/Kathmandu', 'Y-m-d', 1, 1, 0, 1, '', '', 'Nabil Bank', '12000000039494848', 'Kosps', 1, 500.00, 1000.00, 3, 7, '14:00:00', 0, NULL, 587, NULL, NULL, 'tls', 'Your Order Confirmation', NULL, 0, 13.00, 'VAT', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-06 02:43:57', '2026-03-06 07:02:06');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `profile_picture`, `phone`, `address`, `role`, `status`, `created_at`) VALUES
(2, 'Neshan', 'Neshanshrestha5@gmail.com', '$2y$10$8EBE7aRIVNYT5B6sIn.cjOgs3q3xY6bm9YVTmYxd9ttYhz9bakI9i', 'assets/images/profiles/user_2_1772771717.png', '9800000000', 'lkokmllk', 'user', 'active', '2026-03-05 14:35:14'),
(5, 'Kosps', 'kosps33@gmail.com', '$2y$10$ZSBC3emU7HvUizoWW322iO2POKujdTOooHS92KNy7AJd3OYRj.R9e', NULL, '9800000000', 'WDWD', 'admin', 'active', '2026-03-05 16:37:59');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `added_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `product_id`, `added_date`) VALUES
(4, 2, 9, '2026-03-06 08:43:32'),
(5, 2, 7, '2026-03-06 08:43:44');

-- --------------------------------------------------------

--
-- Structure for view `order_history`
--
DROP TABLE IF EXISTS `order_history`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `order_history`  AS SELECT `o`.`id` AS `order_id`, `o`.`order_number` AS `order_number`, `o`.`user_id` AS `user_id`, `o`.`total_amount` AS `total_amount`, `o`.`status` AS `order_status`, `o`.`payment_method` AS `payment_method`, `o`.`order_date` AS `order_date`, `oi`.`product_id` AS `product_id`, `oi`.`quantity` AS `quantity`, `oi`.`price` AS `item_price`, `p`.`name` AS `product_name`, `p`.`image` AS `product_image` FROM ((`orders` `o` join `order_items` `oi` on(`o`.`id` = `oi`.`order_id`)) join `products` `p` on(`oi`.`product_id` = `p`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blog_categories`
--
ALTER TABLE `blog_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `blog_comments`
--
ALTER TABLE `blog_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `status` (`status`),
  ADD KEY `published_at` (`published_at`);
ALTER TABLE `blog_posts` ADD FULLTEXT KEY `title` (`title`,`content`,`excerpt`);

--
-- Indexes for table `blog_post_tags`
--
ALTER TABLE `blog_post_tags`
  ADD PRIMARY KEY (`post_id`,`tag_id`),
  ADD KEY `tag_id` (`tag_id`);

--
-- Indexes for table `blog_tags`
--
ALTER TABLE `blog_tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_item` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `coupon_id` (`coupon_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `custom_orders`
--
ALTER TABLE `custom_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `offers`
--
ALTER TABLE `offers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `token_2` (`token`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_reviews_product_status` (`product_id`,`status`),
  ADD KEY `idx_reviews_created` (`created_at`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blog_categories`
--
ALTER TABLE `blog_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `blog_comments`
--
ALTER TABLE `blog_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `blog_tags`
--
ALTER TABLE `blog_tags`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `custom_orders`
--
ALTER TABLE `custom_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `email_notifications`
--
ALTER TABLE `email_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `offers`
--
ALTER TABLE `offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blog_comments`
--
ALTER TABLE `blog_comments`
  ADD CONSTRAINT `blog_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blog_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blog_post_tags`
--
ALTER TABLE `blog_post_tags`
  ADD CONSTRAINT `blog_post_tags_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blog_post_tags_ibfk_2` FOREIGN KEY (`tag_id`) REFERENCES `blog_tags` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD CONSTRAINT `coupon_usage_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `custom_orders`
--
ALTER TABLE `custom_orders`
  ADD CONSTRAINT `custom_orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `email_notifications`
--
ALTER TABLE `email_notifications`
  ADD CONSTRAINT `email_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
