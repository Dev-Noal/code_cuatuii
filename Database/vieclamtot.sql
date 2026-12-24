-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 24, 2026 lúc 07:33 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `vieclamtot`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cong_viec`
--

CREATE TABLE `cong_viec` (
  `job_id` int(11) NOT NULL,
  `employer_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `work_type_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `salary_min` decimal(18,2) DEFAULT NULL,
  `salary_max` decimal(18,2) DEFAULT NULL,
  `salary_currency` varchar(10) DEFAULT 'VND',
  `work_location` varchar(255) DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `requirements` longtext DEFAULT NULL,
  `benefits` longtext DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `job_status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp(),
  `reject_reason` varchar(255) DEFAULT NULL
) ;

--
-- Đang đổ dữ liệu cho bảng `cong_viec`
--

INSERT INTO `cong_viec` (`job_id`, `employer_id`, `category_id`, `work_type_id`, `title`, `salary_min`, `salary_max`, `salary_currency`, `work_location`, `description`, `requirements`, `benefits`, `deadline`, `job_status`, `created_at`, `updated_at`, `reject_reason`) VALUES
(301, 114, 1, 1, 'Lập trình viên Java Backend', 18000000.00, 35000000.00, 'VND', 'Hà Nội', 'Phát triển và bảo trì dịch vụ backend cho dự án của khách hàng nước ngoài, làm việc theo mô hình Agile.', 'Có kinh nghiệm Java, Spring Boot và SQL; đọc hiểu tài liệu tiếng Anh.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-19', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(302, 114, 1, 1, 'Kỹ sư kiểm thử phần mềm (Tester)', 12000000.00, 22000000.00, 'VND', 'Quy Nhơn, Bình Định', 'Viết test case, kiểm thử thủ công và tự động, theo dõi và báo cáo lỗi cho nhóm phát triển.', 'Hiểu quy trình kiểm thử, biết SQL cơ bản; ưu tiên biết Selenium.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-12', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(303, 114, 1, 3, 'Thực tập sinh lập trình .NET', 3000000.00, 5000000.00, 'VND', 'Đà Nẵng', 'Tham gia dự án thực tế cùng mentor và làm quen quy trình phát triển phần mềm chuyên nghiệp.', 'Sinh viên năm cuối ngành CNTT, nắm vững C# và lập trình hướng đối tượng.', 'Có hỗ trợ phụ cấp thực tập; được mentor hướng dẫn; ưu tiên tuyển dụng chính thức khi hoàn thành tốt.', '2027-01-04', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(304, 114, 1, 4, 'Chuyên viên phân tích nghiệp vụ (BA)', 20000000.00, 32000000.00, 'VND', 'TP. Hồ Chí Minh', 'Thu thập yêu cầu, viết tài liệu đặc tả và làm cầu nối giữa khách hàng với đội phát triển.', 'Có từ 2 năm kinh nghiệm BA, thành thạo UML và tiếng Anh giao tiếp.', 'Hợp đồng rõ ràng, lương trả đúng hạn; có cơ hội ký hợp đồng dài hạn khi đạt yêu cầu.', '2027-01-26', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(305, 115, 1, 1, 'Kỹ sư quản trị hệ thống mạng', 12000000.00, 20000000.00, 'VND', 'Buôn Ma Thuột, Đắk Lắk', 'Vận hành, giám sát và xử lý sự cố hạ tầng mạng tại khu vực phụ trách.', 'Tốt nghiệp CNTT hoặc Điện tử - Viễn thông; có CCNA là lợi thế.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-14', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(306, 115, 3, 1, 'Nhân viên kinh doanh giải pháp doanh nghiệp', 9000000.00, 18000000.00, 'VND', 'Gia Nghĩa, Đắk Nông', 'Tư vấn dịch vụ internet, chữ ký số và giải pháp chuyển đổi số cho khách hàng doanh nghiệp.', 'Giao tiếp tốt, chịu được áp lực doanh số; ưu tiên có kinh nghiệm bán hàng B2B.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-09', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(307, 116, 1, 1, 'Lập trình viên Frontend ReactJS', 20000000.00, 38000000.00, 'VND', 'TP. Hồ Chí Minh', 'Xây dựng giao diện web hiệu năng cao cho sản phẩm có lượng người dùng lớn.', 'Thành thạo ReactJS, TypeScript; hiểu về tối ưu hiệu năng và responsive.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-22', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(308, 116, 6, 1, 'Nhà thiết kế UI/UX', 18000000.00, 32000000.00, 'VND', 'TP. Hồ Chí Minh', 'Nghiên cứu người dùng, dựng wireframe, prototype và thiết kế giao diện ứng dụng.', 'Thành thạo Figma, có portfolio các dự án UI/UX đã thực hiện.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-16', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(309, 116, 2, 1, 'Chuyên viên Marketing sản phẩm số', 15000000.00, 28000000.00, 'VND', 'TP. Hồ Chí Minh', 'Lập kế hoạch và triển khai chiến dịch marketing cho sản phẩm số, phân tích hiệu quả từng kênh.', 'Có 2 năm kinh nghiệm digital marketing, biết dùng Google Analytics.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-10', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(310, 117, 14, 1, 'Chuyên viên vận hành sàn thương mại điện tử', 12000000.00, 20000000.00, 'VND', 'TP. Hồ Chí Minh', 'Quản lý danh mục sản phẩm, chương trình khuyến mãi và hiệu quả bán hàng trên sàn.', 'Có tư duy số liệu, thành thạo Excel; ưu tiên đã làm thương mại điện tử.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-07', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(311, 117, 6, 1, 'Nhà thiết kế đồ họa thương mại điện tử', 10000000.00, 16000000.00, 'VND', 'TP. Hồ Chí Minh', 'Thiết kế banner, ảnh sản phẩm và ấn phẩm cho các chiến dịch khuyến mãi.', 'Thành thạo Photoshop, Illustrator; có óc thẩm mỹ tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-03', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(312, 117, 15, 1, 'Nhân viên chăm sóc khách hàng', 8000000.00, 12000000.00, 'VND', 'TP. Hồ Chí Minh', 'Tiếp nhận và xử lý yêu cầu hỗ trợ của khách hàng qua điện thoại, chat và email.', 'Giọng nói rõ ràng, kiên nhẫn; có thể làm việc theo ca.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-01', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(313, 118, 14, 1, 'Chuyên viên quản lý ngành hàng', 15000000.00, 25000000.00, 'VND', 'TP. Hồ Chí Minh', 'Phát triển ngành hàng, làm việc với nhà bán hàng để tăng doanh số và mở rộng sản phẩm.', 'Ưu tiên có kinh nghiệm bán lẻ hoặc thương mại điện tử, tư duy phân tích tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-18', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(314, 118, 14, 2, 'Nhân viên livestream bán hàng', 6000000.00, 10000000.00, 'VND', 'TP. Hồ Chí Minh', 'Dẫn livestream giới thiệu sản phẩm, tương tác với người xem và chốt đơn.', 'Tự tin trước ống kính, nói chuyện lôi cuốn; có thể làm ca tối.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2027-01-05', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(315, 118, 15, 4, 'Nhân viên chăm sóc khách hàng (ca xoay)', 8000000.00, 11000000.00, 'VND', 'TP. Hồ Chí Minh', 'Hỗ trợ người mua và người bán giải quyết đơn hàng, hoàn tiền và khiếu nại.', 'Tốt nghiệp THPT trở lên, giao tiếp tốt, sẵn sàng làm ca xoay.', 'Hợp đồng rõ ràng, lương trả đúng hạn; có cơ hội ký hợp đồng dài hạn khi đạt yêu cầu.', '2026-12-31', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(316, 118, 9, 1, 'Nhân viên điều phối kho', 9000000.00, 14000000.00, 'VND', 'Bình Dương', 'Theo dõi tồn kho, điều phối nhập xuất hàng và đảm bảo giao hàng đúng hạn.', 'Biết sử dụng Excel; có kinh nghiệm kho vận là lợi thế.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-13', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(317, 119, 1, 1, 'Kỹ sư dữ liệu (Data Engineer)', 25000000.00, 45000000.00, 'VND', 'TP. Hồ Chí Minh', 'Xây dựng và vận hành pipeline dữ liệu phục vụ phân tích và các mô hình học máy.', 'Thành thạo Python, SQL, Spark hoặc Airflow; từ 2 năm kinh nghiệm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-24', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(318, 119, 4, 1, 'Chuyên viên quản lý rủi ro', 18000000.00, 30000000.00, 'VND', 'TP. Hồ Chí Minh', 'Đánh giá và giám sát rủi ro giao dịch, xây dựng quy tắc phát hiện gian lận.', 'Tốt nghiệp Tài chính, Toán hoặc Thống kê; có tư duy phân tích dữ liệu.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-21', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(319, 119, 2, 3, 'Thực tập sinh Content Marketing', 3000000.00, 5000000.00, 'VND', 'TP. Hồ Chí Minh', 'Viết nội dung cho website, fanpage và các chiến dịch truyền thông của công ty.', 'Sinh viên năm 3 - 4, viết tốt, yêu thích mạng xã hội.', 'Có hỗ trợ phụ cấp thực tập; được mentor hướng dẫn; ưu tiên tuyển dụng chính thức khi hoàn thành tốt.', '2027-01-02', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(320, 120, 4, 1, 'Chuyên viên quan hệ khách hàng cá nhân', 12000000.00, 25000000.00, 'VND', 'Hà Nội', 'Tư vấn sản phẩm tài khoản, thẻ, tiết kiệm và chăm sóc danh mục khách hàng được giao.', 'Tốt nghiệp Kinh tế - Tài chính - Ngân hàng, giao tiếp tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-15', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(321, 120, 4, 1, 'Chuyên viên phân tích tín dụng', 15000000.00, 28000000.00, 'VND', 'TP. Hồ Chí Minh', 'Thẩm định hồ sơ vay, phân tích báo cáo tài chính của khách hàng doanh nghiệp.', 'Có kiến thức tín dụng và đọc hiểu báo cáo tài chính; ưu tiên 2 năm kinh nghiệm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-20', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(322, 120, 3, 1, 'Chuyên viên tư vấn tài chính', 10000000.00, 20000000.00, 'VND', 'Đà Nẵng', 'Tư vấn giải pháp tài chính cho khách hàng cá nhân và hộ kinh doanh.', 'Chịu được áp lực chỉ tiêu, kỹ năng thuyết phục tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-08', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(323, 121, 4, 1, 'Giao dịch viên', 8000000.00, 13000000.00, 'VND', 'Quy Nhơn, Bình Định', 'Thực hiện giao dịch tại quầy: nhận tiền gửi, chuyển tiền, thanh toán và tư vấn khách hàng.', 'Tốt nghiệp Ngân hàng hoặc Kế toán, cẩn thận, trung thực.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-11', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(324, 121, 4, 1, 'Cán bộ tín dụng', 10000000.00, 17000000.00, 'VND', 'Gia Nghĩa, Đắk Nông', 'Tìm kiếm khách hàng, thẩm định và theo dõi các khoản vay nông nghiệp, nông thôn.', 'Am hiểu địa bàn, sẵn sàng đi thực địa; ưu tiên có kinh nghiệm tín dụng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-17', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(325, 121, 5, 4, 'Nhân viên hành chính văn phòng', 7000000.00, 10000000.00, 'VND', 'Buôn Ma Thuột, Đắk Lắk', 'Quản lý văn thư, hồ sơ, lịch họp và hỗ trợ các hoạt động hành chính của chi nhánh.', 'Thành thạo Word, Excel; cẩn thận và có trách nhiệm.', 'Hợp đồng rõ ràng, lương trả đúng hạn; có cơ hội ký hợp đồng dài hạn khi đạt yêu cầu.', '2027-01-06', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(326, 122, 3, 1, 'Nhân viên kinh doanh khu vực', 10000000.00, 16000000.00, 'VND', 'Cần Thơ', 'Phát triển điểm bán, chăm sóc nhà phân phối và đạt chỉ tiêu doanh số tại khu vực Tây Nam Bộ.', 'Có xe máy, sẵn sàng đi tuyến; ưu tiên kinh nghiệm ngành hàng tiêu dùng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-14', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(327, 122, 10, 1, 'Kỹ sư vận hành dây chuyền sản xuất', 12000000.00, 20000000.00, 'VND', 'Bình Dương', 'Vận hành, giám sát dây chuyền và đảm bảo chất lượng, an toàn thực phẩm.', 'Tốt nghiệp Cơ khí, Điện hoặc Công nghệ thực phẩm; chịu được ca kíp.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-19', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(328, 122, 2, 1, 'Chuyên viên Brand Marketing', 18000000.00, 30000000.00, 'VND', 'TP. Hồ Chí Minh', 'Xây dựng kế hoạch thương hiệu, phối hợp agency triển khai các chiến dịch truyền thông.', 'Từ 3 năm kinh nghiệm brand hoặc trade marketing, tư duy chiến lược.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-29', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(329, 122, 13, 1, 'Kỹ sư chăn nuôi bò sữa', 12000000.00, 18000000.00, 'VND', 'Đà Lạt, Lâm Đồng', 'Theo dõi sức khỏe đàn bò, dinh dưỡng và quy trình vắt sữa tại trang trại.', 'Tốt nghiệp Chăn nuôi - Thú y, có thể làm việc tại trang trại.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-02-01', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(330, 123, 3, 1, 'Giám sát bán hàng khu vực', 15000000.00, 25000000.00, 'VND', 'Hà Nội', 'Quản lý đội ngũ bán hàng, theo dõi doanh số và độ phủ sản phẩm tại các kênh phân phối.', 'Từ 2 năm kinh nghiệm giám sát bán hàng ngành hàng tiêu dùng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-16', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(331, 123, 4, 1, 'Kế toán tổng hợp', 12000000.00, 18000000.00, 'VND', 'TP. Hồ Chí Minh', 'Hạch toán nghiệp vụ, đối chiếu công nợ và lập báo cáo tài chính hàng tháng.', 'Tốt nghiệp Kế toán, thành thạo Excel và phần mềm kế toán.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-10', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(332, 124, 3, 1, 'Nhân viên tư vấn bán hàng', 8000000.00, 15000000.00, 'VND', 'Quy Nhơn, Bình Định', 'Tư vấn điện thoại, laptop và phụ kiện cho khách tại cửa hàng, chăm sóc sau bán.', 'Ưu tiên người am hiểu công nghệ, giao tiếp tốt, tận tâm với khách hàng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-04', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(333, 124, 3, 2, 'Nhân viên bán hàng bán thời gian', 4000000.00, 6000000.00, 'VND', 'Nha Trang, Khánh Hòa', 'Hỗ trợ bán hàng tại cửa hàng vào ca chiều và cuối tuần.', 'Sinh viên hoặc người có thời gian linh hoạt, nhanh nhẹn, trung thực.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2026-12-30', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(334, 124, 3, 1, 'Cửa hàng trưởng', 15000000.00, 25000000.00, 'VND', 'Gia Nghĩa, Đắk Nông', 'Quản lý vận hành cửa hàng, đội ngũ nhân viên và đảm bảo chỉ tiêu doanh thu.', 'Từ 2 năm kinh nghiệm quản lý bán lẻ, kỹ năng lãnh đạo nhóm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-24', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(335, 124, 10, 1, 'Kỹ thuật viên sửa chữa thiết bị', 8000000.00, 12000000.00, 'VND', 'Huế', 'Kiểm tra, sửa chữa điện thoại và thiết bị điện tử cho khách tại trung tâm bảo hành.', 'Tốt nghiệp trung cấp trở lên ngành Điện tử; ưu tiên có kinh nghiệm sửa chữa.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-07', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(336, 125, 10, 1, 'Kỹ sư sản xuất ô tô', 15000000.00, 28000000.00, 'VND', 'Hải Phòng', 'Giám sát công đoạn lắp ráp, cải tiến năng suất và chất lượng trên dây chuyền.', 'Tốt nghiệp Cơ khí - Ô tô, hiểu về Lean và 5S.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-22', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(337, 125, 10, 1, 'Kỹ sư chất lượng (QC)', 13000000.00, 22000000.00, 'VND', 'Hải Phòng', 'Kiểm soát chất lượng đầu vào và thành phẩm, lập báo cáo sai lỗi và đề xuất cải tiến.', 'Biết đọc bản vẽ kỹ thuật, có kiến thức về các công cụ quản lý chất lượng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-18', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(338, 125, 1, 1, 'Kỹ sư phần mềm nhúng ô tô', 22000000.00, 40000000.00, 'VND', 'Hà Nội', 'Phát triển phần mềm điều khiển cho các hệ thống điện tử trên xe.', 'Thành thạo C/C++, hiểu về CAN bus; có kinh nghiệm embedded là lợi thế.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-27', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(339, 126, 5, 1, 'Chuyên viên tuyển dụng', 12000000.00, 20000000.00, 'VND', 'Hà Nội', 'Đăng tin, sàng lọc hồ sơ, phỏng vấn và đề xuất ứng viên cho các đơn vị thành viên.', 'Có từ 1 năm kinh nghiệm tuyển dụng, giao tiếp và đánh giá ứng viên tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-09', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(340, 126, 12, 1, 'Kỹ sư giám sát thi công', 15000000.00, 25000000.00, 'VND', 'Hà Nội', 'Giám sát chất lượng, tiến độ và an toàn thi công các dự án dân dụng.', 'Tốt nghiệp Xây dựng, có chứng chỉ giám sát; từ 3 năm kinh nghiệm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-23', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(341, 127, 8, 1, 'Tiếp viên hàng không', 15000000.00, 25000000.00, 'VND', 'Hà Nội', 'Đảm bảo an toàn và phục vụ hành khách trên các chuyến bay nội địa và quốc tế.', 'Sức khỏe đạt chuẩn hàng không, tiếng Anh giao tiếp tốt, tác phong chuyên nghiệp.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-02-03', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(342, 127, 3, 1, 'Nhân viên bán vé và dịch vụ khách hàng', 8000000.00, 13000000.00, 'VND', 'Đà Nẵng', 'Tư vấn, đặt vé và hỗ trợ khách hàng tại phòng vé.', 'Tốt nghiệp Cao đẳng trở lên, tiếng Anh cơ bản, tư vấn tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-12', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(343, 127, 10, 1, 'Kỹ thuật viên bảo dưỡng tàu bay', 15000000.00, 28000000.00, 'VND', 'TP. Hồ Chí Minh', 'Thực hiện bảo dưỡng định kỳ và khắc phục sự cố kỹ thuật trên tàu bay.', 'Tốt nghiệp Kỹ thuật hàng không hoặc Cơ khí; đọc tài liệu kỹ thuật tiếng Anh.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-30', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(344, 128, 8, 1, 'Nhân viên dịch vụ mặt đất', 9000000.00, 14000000.00, 'VND', 'Đà Nẵng', 'Hỗ trợ làm thủ tục, hướng dẫn hành khách và điều phối hành lý tại sân bay.', 'Tiếng Anh giao tiếp, sức khỏe tốt, sẵn sàng làm ca kíp.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-08', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(345, 128, 15, 1, 'Nhân viên tổng đài chăm sóc khách hàng', 8000000.00, 12000000.00, 'VND', 'Hà Nội', 'Tiếp nhận cuộc gọi, hỗ trợ đặt vé, đổi vé và giải đáp thắc mắc của hành khách.', 'Giọng nói rõ ràng, xử lý tình huống tốt, làm việc theo ca.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-03', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(346, 129, 8, 2, 'Nhân viên pha chế bán thời gian', 4000000.00, 7000000.00, 'VND', 'Nha Trang, Khánh Hòa', 'Pha chế đồ uống theo công thức chuẩn và giữ vệ sinh quầy bar.', 'Nhanh nhẹn, trung thực; không cần kinh nghiệm, được đào tạo.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2026-12-29', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(347, 129, 8, 1, 'Quản lý cửa hàng', 14000000.00, 20000000.00, 'VND', 'Đà Nẵng', 'Điều hành hoạt động cửa hàng, quản lý nhân sự và chất lượng dịch vụ.', 'Từ 2 năm kinh nghiệm quản lý F&B, kỹ năng lãnh đạo tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-20', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(348, 129, 8, 1, 'Nhân viên phục vụ', 6000000.00, 9000000.00, 'VND', 'Huế', 'Đón khách, nhận order, phục vụ và hỗ trợ thanh toán tại cửa hàng.', 'Giao tiếp lịch sự, chịu khó, có thể làm theo ca.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-01', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(349, 130, 8, 2, 'Nhân viên pha chế (Barista)', 4000000.00, 7000000.00, 'VND', 'Đà Lạt, Lâm Đồng', 'Pha chế, phục vụ khách tại quán và giữ gìn không gian sạch đẹp.', 'Yêu thích cà phê, thái độ vui vẻ; ưu tiên có kinh nghiệm pha chế.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2027-01-02', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(350, 130, 2, 1, 'Chuyên viên Social Media', 12000000.00, 18000000.00, 'VND', 'TP. Hồ Chí Minh', 'Quản lý fanpage, lên ý tưởng nội dung và theo dõi tương tác trên mạng xã hội.', 'Có kinh nghiệm quản lý kênh social, tư duy sáng tạo, viết tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-11', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(351, 131, 8, 1, 'Nhân viên lễ tân khách sạn', 8000000.00, 12000000.00, 'VND', 'Đà Nẵng', 'Đón tiếp khách, làm thủ tục nhận - trả phòng và xử lý đặt phòng.', 'Tiếng Anh giao tiếp, tác phong chuyên nghiệp, thái độ phục vụ tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-07', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(352, 131, 8, 1, 'Giám sát nhà hàng', 12000000.00, 18000000.00, 'VND', 'Nha Trang, Khánh Hòa', 'Giám sát ca phục vụ, đào tạo nhân viên và đảm bảo tiêu chuẩn dịch vụ.', 'Từ 2 năm kinh nghiệm giám sát nhà hàng - khách sạn, tiếng Anh tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-21', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(353, 131, 8, 3, 'Thực tập sinh quản trị khách sạn', 3000000.00, 5000000.00, 'VND', 'Phú Quốc, Kiên Giang', 'Luân phiên các bộ phận lễ tân, buồng phòng và nhà hàng để học nghiệp vụ.', 'Sinh viên ngành Quản trị khách sạn, tiếng Anh tốt, chịu khó học hỏi.', 'Có hỗ trợ phụ cấp thực tập; được mentor hướng dẫn; ưu tiên tuyển dụng chính thức khi hoàn thành tốt.', '2027-02-03', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(354, 132, 11, 1, 'Dược sĩ bán hàng', 10000000.00, 15000000.00, 'VND', 'TP. Hồ Chí Minh', 'Tư vấn sử dụng thuốc, bán hàng và quản lý tồn kho tại nhà thuốc.', 'Tốt nghiệp Cao đẳng hoặc Đại học Dược, có chứng chỉ hành nghề.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-07', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(355, 132, 11, 2, 'Dược sĩ bán thời gian', 5000000.00, 8000000.00, 'VND', 'Cần Thơ', 'Tư vấn và bán thuốc theo ca tại nhà thuốc trong tuần.', 'Có bằng Dược và chứng chỉ hành nghề, sắp xếp được ca linh hoạt.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2027-01-05', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(356, 133, 11, 1, 'Điều dưỡng viên', 9000000.00, 15000000.00, 'VND', 'Nha Trang, Khánh Hòa', 'Chăm sóc người bệnh nội trú, thực hiện y lệnh và theo dõi chỉ số sinh hiệu.', 'Tốt nghiệp Cao đẳng hoặc Đại học Điều dưỡng, có chứng chỉ hành nghề.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-15', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(357, 133, 11, 1, 'Bác sĩ nội tổng quát', 25000000.00, 45000000.00, 'VND', 'Đà Nẵng', 'Khám, chẩn đoán và điều trị bệnh nội khoa cho người bệnh ngoại trú và nội trú.', 'Tốt nghiệp Đại học Y, có chứng chỉ hành nghề; ưu tiên chuyên khoa nội.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-02-08', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(358, 133, 5, 1, 'Nhân viên hành chính bệnh viện', 8000000.00, 11000000.00, 'VND', 'Hà Nội', 'Quản lý hồ sơ, văn thư và hỗ trợ điều phối công việc giữa các khoa.', 'Thành thạo tin học văn phòng, cẩn thận, giao tiếp tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-04', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(359, 134, 11, 1, 'Trình dược viên', 10000000.00, 18000000.00, 'VND', 'Cần Thơ', 'Giới thiệu sản phẩm thuốc cho bác sĩ, nhà thuốc và bệnh viện trong khu vực.', 'Tốt nghiệp Dược hoặc Y; có khả năng đi lại, giao tiếp thuyết phục.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-16', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(360, 134, 10, 1, 'Kỹ thuật viên sản xuất dược phẩm', 9000000.00, 14000000.00, 'VND', 'Cần Thơ', 'Vận hành thiết bị sản xuất, ghi chép hồ sơ lô theo tiêu chuẩn GMP.', 'Tốt nghiệp Dược hoặc Hóa, hiểu biết GMP, cẩn thận.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-13', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(361, 135, 10, 1, 'Kỹ sư sản xuất', 14000000.00, 24000000.00, 'VND', 'Bắc Ninh', 'Quản lý chuyền sản xuất, cải tiến quy trình và giảm tỷ lệ lỗi.', 'Tốt nghiệp Cơ khí hoặc Điện tử; đọc hiểu tài liệu kỹ thuật tiếng Anh.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-20', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(362, 135, 10, 4, 'Công nhân vận hành máy', 8000000.00, 12000000.00, 'VND', 'Bắc Ninh', 'Vận hành máy theo quy trình, kiểm tra sản phẩm và giữ vệ sinh khu vực làm việc.', 'Sức khỏe tốt, làm việc theo ca, tuân thủ quy định an toàn.', 'Hợp đồng rõ ràng, lương trả đúng hạn; có cơ hội ký hợp đồng dài hạn khi đạt yêu cầu.', '2027-01-04', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(363, 136, 10, 1, 'Kỹ sư kiểm thử vi mạch', 20000000.00, 35000000.00, 'VND', 'TP. Hồ Chí Minh', 'Xây dựng và thực hiện quy trình kiểm thử chip, phân tích kết quả và xử lý lỗi.', 'Tốt nghiệp Điện tử - Viễn thông, tiếng Anh tốt, hiểu về bán dẫn.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-26', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(364, 136, 10, 3, 'Thực tập sinh kỹ thuật', 4000000.00, 7000000.00, 'VND', 'TP. Hồ Chí Minh', 'Hỗ trợ kỹ sư đo kiểm, ghi chép dữ liệu và học quy trình sản xuất vi mạch.', 'Sinh viên năm cuối ngành Điện - Điện tử, tiếng Anh đọc hiểu tốt.', 'Có hỗ trợ phụ cấp thực tập; được mentor hướng dẫn; ưu tiên tuyển dụng chính thức khi hoàn thành tốt.', '2027-01-18', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(365, 137, 9, 1, 'Nhân viên giao nhận', 8000000.00, 13000000.00, 'VND', 'Quy Nhơn, Bình Định', 'Nhận và giao bưu gửi theo tuyến, thu hộ tiền và cập nhật trạng thái đơn.', 'Có xe máy, giấy phép lái xe, trung thực và nhanh nhẹn.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-02', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(366, 137, 9, 1, 'Điều phối viên vận chuyển', 10000000.00, 15000000.00, 'VND', 'Hà Nội', 'Phân tuyến, điều phối đội xe và theo dõi tiến độ giao nhận hàng hóa.', 'Có kinh nghiệm kho vận hoặc điều phối, thành thạo Excel.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-10', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(367, 138, 9, 1, 'Nhân viên giao hàng', 8000000.00, 15000000.00, 'VND', 'Buôn Ma Thuột, Đắk Lắk', 'Giao hàng cho khách theo tuyến và thu hộ tiền COD.', 'Có xe máy, am hiểu đường phố, trung thực.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2026-12-30', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(368, 138, 9, 1, 'Nhân viên quản lý kho', 9000000.00, 14000000.00, 'VND', 'Bình Dương', 'Kiểm đếm, sắp xếp hàng hóa và cập nhật hệ thống quản lý kho.', 'Có kinh nghiệm quản lý kho, sử dụng thành thạo Excel.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-12', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(369, 139, 3, 1, 'Chuyên viên phát triển đối tác', 12000000.00, 20000000.00, 'VND', 'Đà Nẵng', 'Tìm kiếm, ký kết và chăm sóc đối tác nhà hàng, cửa hàng trên nền tảng.', 'Kỹ năng đàm phán tốt, ưu tiên có kinh nghiệm kinh doanh B2B.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-14', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(370, 139, 15, 1, 'Chuyên viên hỗ trợ tài xế', 9000000.00, 14000000.00, 'VND', 'TP. Hồ Chí Minh', 'Giải đáp thắc mắc, hướng dẫn đăng ký và xử lý sự cố cho tài xế đối tác.', 'Giao tiếp kiên nhẫn, biết dùng công cụ quản lý ticket.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-06', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(371, 140, 12, 1, 'Kỹ sư công trường', 15000000.00, 25000000.00, 'VND', 'TP. Hồ Chí Minh', 'Triển khai thi công, kiểm tra chất lượng và báo cáo tiến độ công trình.', 'Tốt nghiệp Xây dựng, có từ 2 năm kinh nghiệm hiện trường.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-25', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(372, 140, 12, 1, 'Kỹ sư dự toán', 14000000.00, 22000000.00, 'VND', 'Hà Nội', 'Bóc tách khối lượng, lập dự toán và theo dõi thanh quyết toán.', 'Thành thạo AutoCAD, Excel; hiểu về định mức xây dựng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-17', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(373, 141, 3, 1, 'Chuyên viên tư vấn bất động sản', NULL, NULL, 'VND', 'TP. Hồ Chí Minh', 'Tư vấn sản phẩm dự án, dẫn khách tham quan và hỗ trợ ký hợp đồng. Thu nhập gồm lương cơ bản và hoa hồng.', 'Giao tiếp tốt, chủ động tìm kiếm khách hàng; mức lương thỏa thuận khi phỏng vấn.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-02-03', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(374, 141, 12, 1, 'Kiến trúc sư', 18000000.00, 30000000.00, 'VND', 'TP. Hồ Chí Minh', 'Triển khai concept, hồ sơ thiết kế và phối hợp các bộ môn trong dự án.', 'Tốt nghiệp Kiến trúc, thành thạo Revit và AutoCAD; từ 3 năm kinh nghiệm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-29', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(375, 142, 3, 1, 'Quản lý bán hàng khu vực', 25000000.00, 40000000.00, 'VND', 'Hà Nội', 'Quản lý kênh phân phối, phát triển doanh số và đội ngũ bán hàng khu vực.', 'Từ 5 năm kinh nghiệm ngành hàng tiêu dùng, kỹ năng lãnh đạo.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-02-01', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(376, 142, 13, 1, 'Chuyên viên môi trường - an toàn - sức khỏe', 15000000.00, 25000000.00, 'VND', 'Bình Dương', 'Giám sát tuân thủ môi trường và an toàn lao động tại nhà máy.', 'Tốt nghiệp Môi trường hoặc An toàn lao động, hiểu quy định pháp luật liên quan.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-23', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(377, 143, 3, 1, 'Nhân viên bán hàng siêu thị', 7000000.00, 10000000.00, 'VND', 'Cần Thơ', 'Sắp xếp hàng hóa, tư vấn khách và hỗ trợ thanh toán tại siêu thị.', 'Nhanh nhẹn, trung thực, có thể làm theo ca.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2026-12-31', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(378, 143, 5, 1, 'Chuyên viên nhân sự C&B', 12000000.00, 18000000.00, 'VND', 'TP. Hồ Chí Minh', 'Tính lương, quản lý bảo hiểm và xây dựng chế độ đãi ngộ cho nhân viên.', 'Có kinh nghiệm C&B, nắm vững luật lao động và bảo hiểm xã hội.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-12', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(379, 144, 3, 2, 'Nhân viên thu ngân bán thời gian', 4000000.00, 6000000.00, 'VND', 'TP. Hồ Chí Minh', 'Thu ngân, đóng gói hàng hóa và hỗ trợ khách tại quầy.', 'Sinh viên hoặc người cần việc linh hoạt, trung thực, cẩn thận.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2026-12-29', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(380, 144, 15, 1, 'Nhân viên chăm sóc khách hàng', 9000000.00, 12000000.00, 'VND', 'Hà Nội', 'Giải đáp thắc mắc, xử lý khiếu nại và hỗ trợ khách hàng thành viên.', 'Giao tiếp tốt, thái độ thân thiện, kỹ năng giải quyết vấn đề.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-05', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(381, 145, 7, 1, 'Giáo viên tiếng Anh', 15000000.00, 25000000.00, 'VND', 'TP. Hồ Chí Minh', 'Giảng dạy tiếng Anh cho học viên mọi lứa tuổi theo giáo trình của trung tâm.', 'Có IELTS 6.5 trở lên hoặc chứng chỉ TESOL/CELTA, yêu thích giảng dạy.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-19', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(382, 145, 7, 2, 'Trợ giảng tiếng Anh', 4000000.00, 7000000.00, 'VND', 'Đà Nẵng', 'Hỗ trợ giáo viên trong lớp, chấm bài và tổ chức hoạt động cho học viên.', 'Sinh viên ngoại ngữ hoặc tương đương, tiếng Anh giao tiếp tốt.', 'Lịch làm việc linh hoạt; lương trả đúng hạn; được hướng dẫn và đào tạo khi bắt đầu.', '2027-01-04', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(383, 145, 3, 1, 'Nhân viên tư vấn khóa học', 9000000.00, 16000000.00, 'VND', 'Quy Nhơn, Bình Định', 'Tư vấn lộ trình học cho phụ huynh và học viên, theo dõi và chăm sóc khách hàng.', 'Giao tiếp tốt, kiên nhẫn; ưu tiên có kinh nghiệm tư vấn giáo dục.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-09', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(384, 146, 7, 1, 'Giáo viên tiếng Anh trẻ em', 14000000.00, 22000000.00, 'VND', 'Hà Nội', 'Giảng dạy tiếng Anh cho học viên nhỏ tuổi theo phương pháp tương tác.', 'Có chứng chỉ giảng dạy tiếng Anh, yêu trẻ và có kỹ năng quản lý lớp.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-18', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(385, 146, 7, 3, 'Thực tập sinh giảng dạy', 3000000.00, 5000000.00, 'VND', 'Cần Thơ', 'Dự giờ, hỗ trợ lớp học và học cách xây dựng giáo án cùng giáo viên.', 'Sinh viên sư phạm hoặc ngoại ngữ, tiếng Anh tốt.', 'Có hỗ trợ phụ cấp thực tập; được mentor hướng dẫn; ưu tiên tuyển dụng chính thức khi hoàn thành tốt.', '2027-01-11', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(386, 147, 3, 1, 'Nhân viên kinh doanh dịch vụ Internet', 8000000.00, 15000000.00, 'VND', 'Quy Nhơn, Bình Định', 'Tư vấn và lắp đặt dịch vụ Internet cho hộ gia đình và doanh nghiệp nhỏ. Thu nhập gồm lương và hoa hồng.', 'Giao tiếp tốt, chủ động tìm khách hàng.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-04', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(387, 147, 10, 1, 'Kỹ thuật viên triển khai và bảo trì', 8000000.00, 12000000.00, 'VND', 'Gia Nghĩa, Đắk Nông', 'Lắp đặt, bảo trì và xử lý sự cố thiết bị mạng tại nhà khách hàng.', 'Tốt nghiệp Điện tử - Viễn thông hoặc CNTT, sức khỏe tốt, đi lại linh hoạt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-07', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(388, 147, 1, 1, 'Chuyên viên hỗ trợ kỹ thuật (IT Helpdesk)', 9000000.00, 14000000.00, 'VND', 'Đà Nẵng', 'Hỗ trợ người dùng xử lý sự cố phần mềm, mạng và thiết bị văn phòng.', 'Biết cấu hình mạng cơ bản, kỹ năng hướng dẫn người dùng tốt.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-08', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(389, 148, 4, 1, 'Chuyên viên quan hệ khách hàng doanh nghiệp', 15000000.00, 28000000.00, 'VND', 'Hà Nội', 'Phát triển và chăm sóc khách hàng doanh nghiệp về tín dụng và dịch vụ thanh toán.', 'Từ 2 năm kinh nghiệm ngân hàng, có kiến thức tín dụng doanh nghiệp.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-26', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(390, 148, 4, 1, 'Giao dịch viên', 9000000.00, 14000000.00, 'VND', 'Huế', 'Thực hiện giao dịch tại quầy và tư vấn sản phẩm cho khách hàng cá nhân.', 'Tốt nghiệp Ngân hàng - Tài chính, cẩn thận và có trách nhiệm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-14', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(391, 149, 10, 1, 'Kỹ sư cơ điện', 15000000.00, 26000000.00, 'VND', 'TP. Hồ Chí Minh', 'Thiết kế, lắp đặt và bảo trì hệ thống cơ điện trong nhà máy.', 'Tốt nghiệp Cơ điện tử, Điện hoặc Cơ khí; đọc hiểu tài liệu tiếng Anh.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-21', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(392, 149, 1, 1, 'Kỹ sư phần mềm Embedded C', 20000000.00, 35000000.00, 'VND', 'TP. Hồ Chí Minh', 'Phát triển firmware cho các hệ thống điều khiển ô tô và công nghiệp.', 'Thành thạo C/C++, hiểu RTOS và các giao thức CAN, SPI, I2C.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-27', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(393, 150, 10, 1, 'Kỹ sư cơ khí bảo trì', 13000000.00, 22000000.00, 'VND', 'Hải Dương', 'Bảo trì định kỳ máy móc, thiết bị và xử lý sự cố trong nhà máy thép.', 'Tốt nghiệp Cơ khí, có kinh nghiệm bảo trì thiết bị công nghiệp.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-20', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(394, 150, 13, 1, 'Kỹ sư môi trường', 12000000.00, 20000000.00, 'VND', 'Hải Dương', 'Vận hành hệ thống xử lý chất thải, quan trắc môi trường và lập báo cáo.', 'Tốt nghiệp Kỹ thuật môi trường, hiểu quy định về xả thải.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-18', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(395, 151, 3, 1, 'Nhân viên bán hàng', 7000000.00, 10000000.00, 'VND', 'Gia Nghĩa, Đắk Nông', 'Sắp xếp hàng, tư vấn khách và thu ngân tại cửa hàng thực phẩm tươi sống.', 'Nhanh nhẹn, trung thực, có thể làm việc theo ca.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-01', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(396, 151, 3, 1, 'Cửa hàng trưởng', 12000000.00, 18000000.00, 'VND', 'Cần Thơ', 'Quản lý cửa hàng, nhân sự và bảo đảm doanh thu, hao hụt theo chỉ tiêu.', 'Có kinh nghiệm quản lý bán lẻ, kỹ năng lãnh đạo nhóm.', 'Hưởng lương và bảo hiểm theo quy định; thưởng theo hiệu quả công việc; môi trường chuyên nghiệp, có cơ hội thăng tiến.', '2027-01-22', 'published', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(397, 153, 15, 1, 'Nhân Viên Cân Ký Nhôm Nhựa', 5000.00, 5000.00, 'VND', 'Tây Sơn, Bình Định', 'Làm không được thì thái zom nó cho mầy chết, mầy biết tính nó rồi đó', NULL, NULL, '2026-12-24', 'published', '2026-12-23 16:52:37', '2026-12-23 16:52:37', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cv`
--

CREATE TABLE `cv` (
  `cv_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `cv_title` varchar(150) NOT NULL,
  `summary` longtext DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `cv`
--

INSERT INTO `cv` (`cv_id`, `candidate_id`, `cv_title`, `summary`, `file_path`, `is_default`, `created_at`, `updated_at`) VALUES
(2, 1, 'lab6 (1)', NULL, 'uploads/cv/cv_1_1796456192_0e1ee7.docx', 1, '2026-12-05 14:36:32', '2026-12-05 14:36:32'),
(3, 1, 'NHIỆM VỤ CỦA TUẦN 8', 'tao là người đụ bò nhất thế giới', 'cv_1_1796524318_d3db83.docx', 0, '2026-12-06 09:31:58', '2026-12-06 09:31:58'),
(4, 5, 'Ke_hoach_GreenBrick_sua_bang_6.1', 'Tao sẽ cho mầy chết đụ bò', 'cv_5_1798034413_84bca9.docx', 0, '2026-12-23 21:00:13', '2026-12-23 21:00:13'),
(5, 5, 'Ke_hoach_GreenBrick_sua_bang_6.1', NULL, 'cv_5_1798038887_40f311.docx', 0, '2026-12-23 22:14:47', '2026-12-23 22:14:47'),
(6, 5, 'cv', NULL, 'cv_5_1798090866_022d37.docx', 0, '2026-12-24 12:41:06', '2026-12-24 12:41:06');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cv_chi_tiet`
--

CREATE TABLE `cv_chi_tiet` (
  `detail_id` int(11) NOT NULL,
  `cv_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `detail_type` varchar(20) DEFAULT NULL,
  `proficiency` varchar(50) DEFAULT NULL,
  `organization_name` varchar(150) DEFAULT NULL,
  `position_or_major` varchar(150) DEFAULT NULL,
  `degree` varchar(100) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `description` longtext DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_muc_cv`
--

CREATE TABLE `danh_muc_cv` (
  `item_id` int(11) NOT NULL,
  `item_type` varchar(20) NOT NULL,
  `item_name` varchar(100) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_muc_nghe`
--

CREATE TABLE `danh_muc_nghe` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `danh_muc_nghe`
--

INSERT INTO `danh_muc_nghe` (`category_id`, `category_name`, `description`) VALUES
(1, 'Công nghệ thông tin', 'Phần mềm, dữ liệu, mạng và hỗ trợ kỹ thuật'),
(2, 'Marketing - Truyền thông', 'Marketing số, quảng cáo và truyền thông'),
(3, 'Kinh doanh - Bán hàng', 'Phát triển khách hàng và bán hàng'),
(4, 'Kế toán - Tài chính', 'Kế toán, ngân hàng và tài chính'),
(5, 'Nhân sự - Hành chính', 'Tuyển dụng và hành chính'),
(6, 'Thiết kế - Sáng tạo', 'Thiết kế đồ họa và UI/UX'),
(7, 'Giáo dục - Đào tạo', 'Giảng dạy và đào tạo'),
(8, 'Du lịch - Nhà hàng - Khách sạn', 'Du lịch, lưu trú và nhà hàng'),
(9, 'Vận tải - Logistics', 'Kho vận và chuỗi cung ứng'),
(10, 'Kỹ thuật - Sản xuất', 'Cơ khí, điện và sản xuất'),
(11, 'Y tế - Dược phẩm', 'Chăm sóc sức khỏe và dược phẩm'),
(12, 'Xây dựng - Kiến trúc', 'Thi công và kiến trúc'),
(13, 'Nông nghiệp - Môi trường', 'Nông nghiệp và môi trường'),
(14, 'Thương mại điện tử', 'Kinh doanh trực tuyến'),
(15, 'Chăm sóc khách hàng', 'Tư vấn và hỗ trợ khách hàng');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ho_so_ung_vien`
--

CREATE TABLE `ho_so_ung_vien` (
  `candidate_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `ho_so_ung_vien`
--

INSERT INTO `ho_so_ung_vien` (`candidate_id`, `user_id`, `full_name`, `phone`, `gender`, `birth_date`, `address`, `avatar_path`) VALUES
(1, 51, 'Thái Bùm', '0353550454', 'Nữ', '2006-07-08', NULL, 'uploads/avatars/avatar_51_1796481436.jpg'),
(3, 153, 'Nguyễn Đức Thịnh', NULL, NULL, NULL, NULL, NULL),
(5, 157, 'Nguyễn Đặng Muộn', '0399416153', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ky_nang`
--

CREATE TABLE `ky_nang` (
  `skill_id` int(11) NOT NULL,
  `skill_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lich_su_trang_thai_ung_tuyen`
--

CREATE TABLE `lich_su_trang_thai_ung_tuyen` (
  `history_id` int(11) NOT NULL,
  `application_id` int(11) NOT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `changed_at` datetime DEFAULT current_timestamp(),
  `changed_by_user_id` int(11) NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `candidate_seen` tinyint(1) NOT NULL DEFAULT 0
) ;

--
-- Đang đổ dữ liệu cho bảng `lich_su_trang_thai_ung_tuyen`
--

INSERT INTO `lich_su_trang_thai_ung_tuyen` (`history_id`, `application_id`, `old_status`, `new_status`, `changed_at`, `changed_by_user_id`, `note`, `candidate_seen`) VALUES
(2, 2, NULL, 'pending', '2026-12-06 09:31:58', 51, 'Ứng viên nộp hồ sơ', 1),
(3, 2, 'pending', 'rejected', '2026-12-06 09:38:07', 154, 'Cập nhật bởi quản trị viên', 1),
(4, 3, NULL, 'pending', '2026-12-23 21:00:13', 157, 'Ứng viên nộp hồ sơ', 1),
(5, 3, 'pending', 'interview', '2026-12-23 21:00:56', 156, 'Nhà tuyển dụng cập nhật', 1),
(6, 3, 'interview', 'pending', '2026-12-23 21:01:05', 156, 'Nhà tuyển dụng cập nhật', 1),
(7, 3, 'pending', 'viewed', '2026-12-23 21:01:07', 156, 'Nhà tuyển dụng cập nhật', 1),
(8, 3, 'viewed', 'interview', '2026-12-23 21:03:13', 156, 'Nhà tuyển dụng cập nhật', 1),
(9, 2, 'rejected', 'accepted', '2026-12-23 21:08:48', 154, 'Cập nhật bởi quản trị viên', 1),
(10, 2, 'accepted', 'viewed', '2026-12-23 21:08:54', 154, 'Cập nhật bởi quản trị viên', 1),
(11, 4, NULL, 'pending', '2026-12-23 22:14:47', 157, 'Ứng viên nộp hồ sơ', 1),
(12, 3, 'interview', 'viewed', '2026-12-24 08:26:22', 156, 'Nhà tuyển dụng cập nhật', 1),
(13, 3, 'viewed', 'interview', '2026-12-24 08:33:31', 156, 'Nhà tuyển dụng cập nhật', 1),
(14, 3, 'interview', 'pending', '2026-12-24 08:42:46', 156, 'Nhà tuyển dụng cập nhật', 0),
(15, 3, 'pending', 'interview', '2026-12-24 08:45:00', 156, 'Thời gian: 09:44 25/12/2026 | Địa điểm: Tại nhà thái zom | Đem theo mã cho tao', 0),
(16, 5, NULL, 'pending', '2026-12-24 12:41:06', 157, 'Ứng viên nộp hồ sơ', 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loai_hinh_lam_viec`
--

CREATE TABLE `loai_hinh_lam_viec` (
  `work_type_id` int(11) NOT NULL,
  `work_type_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `loai_hinh_lam_viec`
--

INSERT INTO `loai_hinh_lam_viec` (`work_type_id`, `work_type_name`) VALUES
(2, 'Bán thời gian'),
(4, 'Hợp đồng'),
(3, 'Thực tập'),
(1, 'Toàn thời gian');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `luot_xem_cong_viec`
--

CREATE TABLE `luot_xem_cong_viec` (
  `view_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `viewer_user_id` int(11) DEFAULT NULL,
  `viewed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `luot_xem_cong_viec`
--

INSERT INTO `luot_xem_cong_viec` (`view_id`, `job_id`, `viewer_user_id`, `viewed_at`) VALUES
(6, 372, 51, '2026-12-05 14:19:09'),
(7, 394, 51, '2026-12-05 14:30:57'),
(8, 390, 51, '2026-12-05 20:14:08'),
(9, 394, 51, '2026-12-06 09:31:23'),
(10, 394, 51, '2026-12-06 09:31:58'),
(11, 397, 157, '2026-12-23 20:58:40'),
(12, 397, 157, '2026-12-23 21:00:13'),
(13, 397, 157, '2026-12-23 21:03:44'),
(14, 321, 157, '2026-12-23 22:09:50'),
(15, 321, 157, '2026-12-23 22:14:47'),
(16, 397, 157, '2026-12-24 08:45:52'),
(17, 397, NULL, '2026-12-24 12:35:26'),
(18, 396, 157, '2026-12-24 12:35:36'),
(19, 396, 157, '2026-12-24 12:41:07');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ngon_ngu`
--

CREATE TABLE `ngon_ngu` (
  `language_id` int(11) NOT NULL,
  `language_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nha_tuyen_dung`
--

CREATE TABLE `nha_tuyen_dung` (
  `employer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `company_address` varchar(255) DEFAULT NULL,
  `company_phone` varchar(20) DEFAULT NULL,
  `company_email` varchar(100) DEFAULT NULL,
  `company_description` longtext DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `contact_name` varchar(100) DEFAULT NULL,
  `contact_gender` varchar(10) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `nha_tuyen_dung`
--

INSERT INTO `nha_tuyen_dung` (`employer_id`, `user_id`, `company_name`, `company_address`, `company_phone`, `company_email`, `company_description`, `logo_path`, `website_url`, `contact_name`, `contact_gender`, `contact_phone`) VALUES
(114, 115, 'FPT Software', 'Hà Nội', NULL, NULL, 'FPT Software hoạt động trong lĩnh vực công nghệ thông tin và chuyển đổi số.', NULL, 'https://fpt-software.com', NULL, NULL, NULL),
(115, 116, 'Viettel', 'Hà Nội', NULL, NULL, 'Viettel hoạt động trong lĩnh vực viễn thông và công nghệ.', NULL, 'https://viettel.com.vn', NULL, NULL, NULL),
(116, 117, 'VNG Corporation', 'TP. Hồ Chí Minh', NULL, NULL, 'VNG Corporation hoạt động trong lĩnh vực internet và giải trí số.', NULL, 'https://vng.com.vn', NULL, NULL, NULL),
(117, 118, 'Tiki', 'TP. Hồ Chí Minh', NULL, NULL, 'Tiki hoạt động trong lĩnh vực thương mại điện tử.', NULL, 'https://tiki.vn', NULL, NULL, NULL),
(118, 119, 'Shopee Việt Nam', 'TP. Hồ Chí Minh', NULL, NULL, 'Shopee Việt Nam hoạt động trong lĩnh vực thương mại điện tử.', NULL, 'https://shopee.vn', NULL, NULL, NULL),
(119, 120, 'MoMo', 'TP. Hồ Chí Minh', NULL, NULL, 'MoMo hoạt động trong lĩnh vực ví điện tử và công nghệ tài chính.', NULL, 'https://momo.vn', NULL, NULL, NULL),
(120, 121, 'Techcombank', 'Hà Nội', NULL, NULL, 'Techcombank hoạt động trong lĩnh vực ngân hàng.', NULL, 'https://techcombank.com', NULL, NULL, NULL),
(121, 122, 'Agribank', 'Hà Nội', NULL, NULL, 'Agribank hoạt động trong lĩnh vực ngân hàng.', NULL, 'https://agribank.com.vn', NULL, NULL, NULL),
(122, 123, 'Vinamilk', 'TP. Hồ Chí Minh', NULL, NULL, 'Vinamilk hoạt động trong lĩnh vực sản xuất sữa và thực phẩm.', NULL, 'https://vinamilk.com.vn', NULL, NULL, NULL),
(123, 124, 'Masan Group', 'TP. Hồ Chí Minh', NULL, NULL, 'Masan Group hoạt động trong lĩnh vực hàng tiêu dùng và bán lẻ.', NULL, 'https://masangroup.com', NULL, NULL, NULL),
(124, 125, 'Thế Giới Di Động', 'TP. Hồ Chí Minh', NULL, NULL, 'Thế Giới Di Động hoạt động trong lĩnh vực bán lẻ điện thoại và điện máy.', NULL, 'https://thegioididong.com', NULL, NULL, NULL),
(125, 126, 'VinFast', 'Hải Phòng', NULL, NULL, 'VinFast hoạt động trong lĩnh vực sản xuất ô tô và xe máy điện.', NULL, 'https://vinfastauto.com', NULL, NULL, NULL),
(126, 127, 'Vingroup', 'Hà Nội', NULL, NULL, 'Vingroup hoạt động trong lĩnh vực tập đoàn đa ngành.', NULL, 'https://vingroup.net', NULL, NULL, NULL),
(127, 128, 'Vietnam Airlines', 'Hà Nội', NULL, NULL, 'Vietnam Airlines hoạt động trong lĩnh vực hàng không.', NULL, 'https://vietnamairlines.com', NULL, NULL, NULL),
(128, 129, 'Vietjet', 'Hà Nội', NULL, NULL, 'Vietjet hoạt động trong lĩnh vực hàng không.', NULL, 'https://vietjetair.com', NULL, NULL, NULL),
(129, 130, 'Highlands Coffee', 'TP. Hồ Chí Minh', NULL, NULL, 'Highlands Coffee hoạt động trong lĩnh vực nhà hàng và đồ uống.', NULL, 'https://highlandscoffee.com.vn', NULL, NULL, NULL),
(130, 131, 'The Coffee House', 'TP. Hồ Chí Minh', NULL, NULL, 'The Coffee House hoạt động trong lĩnh vực nhà hàng và đồ uống.', NULL, 'https://thecoffeehouse.com', NULL, NULL, NULL),
(131, 132, 'Sun Group', 'Hà Nội', NULL, NULL, 'Sun Group hoạt động trong lĩnh vực du lịch, nghỉ dưỡng và giải trí.', NULL, 'https://sungroup.com.vn', NULL, NULL, NULL),
(132, 133, 'Pharmacity', 'TP. Hồ Chí Minh', NULL, NULL, 'Pharmacity hoạt động trong lĩnh vực bán lẻ dược phẩm.', NULL, 'https://pharmacity.vn', NULL, NULL, NULL),
(133, 134, 'Vinmec', 'Hà Nội', NULL, NULL, 'Vinmec hoạt động trong lĩnh vực y tế.', NULL, 'https://vinmec.com', NULL, NULL, NULL),
(134, 135, 'DHG Pharma (Dược Hậu Giang)', 'Cần Thơ', NULL, NULL, 'DHG Pharma (Dược Hậu Giang) hoạt động trong lĩnh vực dược phẩm.', NULL, 'https://dhgpharma.com.vn', NULL, NULL, NULL),
(135, 136, 'Samsung Electronics Việt Nam', 'Bắc Ninh', NULL, NULL, 'Samsung Electronics Việt Nam hoạt động trong lĩnh vực sản xuất điện tử.', NULL, NULL, NULL, NULL, NULL),
(136, 137, 'Intel Products Vietnam', 'TP. Hồ Chí Minh', NULL, NULL, 'Intel Products Vietnam hoạt động trong lĩnh vực sản xuất và kiểm thử bán dẫn.', NULL, NULL, NULL, NULL, NULL),
(137, 138, 'Viettel Post', 'Hà Nội', NULL, NULL, 'Viettel Post hoạt động trong lĩnh vực bưu chính và logistics.', NULL, 'https://viettelpost.vn', NULL, NULL, NULL),
(138, 139, 'Giao Hàng Nhanh', 'TP. Hồ Chí Minh', NULL, NULL, 'Giao Hàng Nhanh hoạt động trong lĩnh vực vận chuyển và logistics.', NULL, 'https://ghn.vn', NULL, NULL, NULL),
(139, 140, 'Grab Việt Nam', 'TP. Hồ Chí Minh', NULL, NULL, 'Grab Việt Nam hoạt động trong lĩnh vực công nghệ và vận tải.', NULL, NULL, NULL, NULL, NULL),
(140, 141, 'Coteccons', 'TP. Hồ Chí Minh', NULL, NULL, 'Coteccons hoạt động trong lĩnh vực xây dựng.', NULL, 'https://coteccons.vn', NULL, NULL, NULL),
(141, 142, 'Novaland', 'TP. Hồ Chí Minh', NULL, NULL, 'Novaland hoạt động trong lĩnh vực bất động sản.', NULL, NULL, NULL, NULL, NULL),
(142, 143, 'Unilever Việt Nam', 'TP. Hồ Chí Minh', NULL, NULL, 'Unilever Việt Nam hoạt động trong lĩnh vực hàng tiêu dùng.', NULL, NULL, NULL, NULL, NULL),
(143, 144, 'Saigon Co.op', 'TP. Hồ Chí Minh', NULL, NULL, 'Saigon Co.op hoạt động trong lĩnh vực bán lẻ.', NULL, NULL, NULL, NULL, NULL),
(144, 145, 'AEON Việt Nam', 'TP. Hồ Chí Minh', NULL, NULL, 'AEON Việt Nam hoạt động trong lĩnh vực bán lẻ.', NULL, NULL, NULL, NULL, NULL),
(145, 146, 'Apollo English', 'TP. Hồ Chí Minh', NULL, NULL, 'Apollo English hoạt động trong lĩnh vực đào tạo tiếng Anh.', NULL, NULL, NULL, NULL, NULL),
(146, 147, 'ILA Vietnam', 'TP. Hồ Chí Minh', NULL, NULL, 'ILA Vietnam hoạt động trong lĩnh vực đào tạo tiếng Anh.', NULL, NULL, NULL, NULL, NULL),
(147, 148, 'FPT Telecom', 'Hà Nội', NULL, NULL, 'FPT Telecom hoạt động trong lĩnh vực viễn thông.', NULL, NULL, NULL, NULL, NULL),
(148, 149, 'Vietcombank', 'Hà Nội', NULL, NULL, 'Vietcombank hoạt động trong lĩnh vực ngân hàng.', NULL, 'https://vietcombank.com.vn', NULL, NULL, NULL),
(149, 150, 'Bosch Việt Nam', 'TP. Hồ Chí Minh', NULL, NULL, 'Bosch Việt Nam hoạt động trong lĩnh vực kỹ thuật và công nghệ.', NULL, NULL, NULL, NULL, NULL),
(150, 151, 'Hòa Phát', 'Hà Nội', NULL, NULL, 'Hòa Phát hoạt động trong lĩnh vực thép và sản xuất công nghiệp.', NULL, 'https://hoaphat.com.vn', NULL, NULL, NULL),
(151, 152, 'Bách Hóa Xanh', 'TP. Hồ Chí Minh', NULL, NULL, 'Bách Hóa Xanh hoạt động trong lĩnh vực bán lẻ thực phẩm.', NULL, NULL, NULL, NULL, NULL),
(152, 155, 'Nhôm Nhựa Thành Chó', 'Gia Lai', '0353550454', 'thaiancuccho@gmail.com', NULL, NULL, NULL, 'Nguyễn Đặng Muộn', 'Nam', '0353550454'),
(153, 156, 'Nhôm Nhựa Thành Thái', 'Gia Lai', '0399416153', 'Thaimapditchaienloirung@gmail.com', '', NULL, '', 'Văn Thành Chó', 'Nam', '0399416153');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tai_khoan`
--

CREATE TABLE `tai_khoan` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `account_status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp(),
  `reject_reason` varchar(255) DEFAULT NULL
) ;

--
-- Đang đổ dữ liệu cho bảng `tai_khoan`
--

INSERT INTO `tai_khoan` (`user_id`, `username`, `email`, `password_hash`, `role`, `account_status`, `created_at`, `updated_at`, `reject_reason`) VALUES
(51, 'Thái Zom', 'muongnguyen56@gmail.com', '$2y$10$GqQfdFO0xIs1nwNWILL0R.19fpCLlMxp8qrFN2ZSpV/TuQLm8/tS6', 'candidate', 'active', '2026-12-05 08:23:50', '2026-12-05 08:23:50', NULL),
(115, 'ntd_demo_01', 'ntd_demo_01@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(116, 'ntd_demo_02', 'ntd_demo_02@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(117, 'ntd_demo_03', 'ntd_demo_03@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(118, 'ntd_demo_04', 'ntd_demo_04@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(119, 'ntd_demo_05', 'ntd_demo_05@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(120, 'ntd_demo_06', 'ntd_demo_06@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(121, 'ntd_demo_07', 'ntd_demo_07@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(122, 'ntd_demo_08', 'ntd_demo_08@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(123, 'ntd_demo_09', 'ntd_demo_09@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(124, 'ntd_demo_10', 'ntd_demo_10@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(125, 'ntd_demo_11', 'ntd_demo_11@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(126, 'ntd_demo_12', 'ntd_demo_12@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(127, 'ntd_demo_13', 'ntd_demo_13@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(128, 'ntd_demo_14', 'ntd_demo_14@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(129, 'ntd_demo_15', 'ntd_demo_15@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(130, 'ntd_demo_16', 'ntd_demo_16@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(131, 'ntd_demo_17', 'ntd_demo_17@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(132, 'ntd_demo_18', 'ntd_demo_18@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(133, 'ntd_demo_19', 'ntd_demo_19@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(134, 'ntd_demo_20', 'ntd_demo_20@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(135, 'ntd_demo_21', 'ntd_demo_21@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(136, 'ntd_demo_22', 'ntd_demo_22@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(137, 'ntd_demo_23', 'ntd_demo_23@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(138, 'ntd_demo_24', 'ntd_demo_24@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(139, 'ntd_demo_25', 'ntd_demo_25@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(140, 'ntd_demo_26', 'ntd_demo_26@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(141, 'ntd_demo_27', 'ntd_demo_27@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(142, 'ntd_demo_28', 'ntd_demo_28@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(143, 'ntd_demo_29', 'ntd_demo_29@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(144, 'ntd_demo_30', 'ntd_demo_30@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(145, 'ntd_demo_31', 'ntd_demo_31@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(146, 'ntd_demo_32', 'ntd_demo_32@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(147, 'ntd_demo_33', 'ntd_demo_33@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(148, 'ntd_demo_34', 'ntd_demo_34@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(149, 'ntd_demo_35', 'ntd_demo_35@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(150, 'ntd_demo_36', 'ntd_demo_36@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(151, 'ntd_demo_37', 'ntd_demo_37@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(152, 'ntd_demo_38', 'ntd_demo_38@vieclamtot.test', 'DEMO_HASH_NOT_FOR_LOGIN', 'employer', 'active', '2026-12-05 14:15:32', '2026-12-05 14:15:32', NULL),
(153, 'Thịnh Mắc Ỉa', 'Thinhia12345@gmail.com', '$2y$10$q2rd5vyLF0g2iQ/WC3ec7OOIEtJqcJ4rG19cWN.JwuBFxXmlZOIfa', 'candidate', 'active', '2026-12-05 21:24:58', '2026-12-05 21:24:58', NULL),
(154, 'admin', 'admin@vieclamtot.test', '$2y$10$pDfcYIfFrbhEKK.JIHztUujcBQMqZKpZwO1V5JXXFY8mLVGMEpdGO', 'admin', 'active', '2026-12-06 08:40:24', '2026-12-06 08:40:24', NULL),
(155, 'thaiancuccho@gmail.com', 'thaiancuccho@gmail.com', '$2y$10$OMOtMM7mpXPjGujvxnGPIOrmRu1QeD2aq6XFuK01Z.u7iURivtnO2', 'employer', 'locked', '2026-12-23 16:22:06', '2026-12-23 16:22:06', NULL),
(156, 'Thaimapditchaienloirung@gmail.com', 'Thaimapditchaienloirung@gmail.com', '$2y$10$vgkIY4/7K2g2pd..Q3cvbuIPiXrhY149pBEDaf7dfi9xWWYiRJ916', 'employer', 'active', '2026-12-23 16:44:05', '2026-12-23 16:44:05', NULL),
(157, 'Nguyễn Đặng Muộn', 'muongnguyen12@gmail.com', '$2y$10$kL5GSViWGEEx/4qC5QZDxu5lfboFSla1Zv1Sjk0Fc5C/8V2uJ3epy', 'candidate', 'active', '2026-12-23 16:59:08', '2026-12-23 16:59:08', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ung_tuyen`
--

CREATE TABLE `ung_tuyen` (
  `application_id` int(11) NOT NULL,
  `job_id` int(11) NOT NULL,
  `cv_id` int(11) NOT NULL,
  `applied_at` datetime DEFAULT current_timestamp(),
  `application_status` varchar(30) NOT NULL DEFAULT 'pending',
  `employer_note` varchar(500) DEFAULT NULL
) ;

--
-- Đang đổ dữ liệu cho bảng `ung_tuyen`
--

INSERT INTO `ung_tuyen` (`application_id`, `job_id`, `cv_id`, `applied_at`, `application_status`, `employer_note`) VALUES
(2, 394, 3, '2026-12-06 09:31:58', 'viewed', NULL),
(3, 397, 4, '2026-12-23 21:00:13', 'interview', 'Thời gian: 09:44 25/12/2026 | Địa điểm: Tại nhà thái zom | Đem theo mã cho tao'),
(4, 321, 5, '2026-12-23 22:14:47', 'pending', NULL),
(5, 396, 6, '2026-12-24 12:41:06', 'pending', NULL);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `cong_viec`
--
ALTER TABLE `cong_viec`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `FK_CongViec_NhaTuyenDung` (`employer_id`),
  ADD KEY `FK_CongViec_DanhMucNghe` (`category_id`),
  ADD KEY `FK_CongViec_LoaiHinh` (`work_type_id`);

--
-- Chỉ mục cho bảng `cv`
--
ALTER TABLE `cv`
  ADD PRIMARY KEY (`cv_id`),
  ADD KEY `FK_CV_UngVien` (`candidate_id`);

--
-- Chỉ mục cho bảng `cv_chi_tiet`
--
ALTER TABLE `cv_chi_tiet`
  ADD PRIMARY KEY (`detail_id`),
  ADD UNIQUE KEY `UQ_CVChiTiet_CV_Item` (`cv_id`,`item_id`),
  ADD KEY `FK_CVChiTiet_DanhMuc` (`item_id`);

--
-- Chỉ mục cho bảng `danh_muc_cv`
--
ALTER TABLE `danh_muc_cv`
  ADD PRIMARY KEY (`item_id`),
  ADD UNIQUE KEY `UQ_DanhMucCV` (`item_type`,`item_name`);

--
-- Chỉ mục cho bảng `danh_muc_nghe`
--
ALTER TABLE `danh_muc_nghe`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Chỉ mục cho bảng `ho_so_ung_vien`
--
ALTER TABLE `ho_so_ung_vien`
  ADD PRIMARY KEY (`candidate_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `ky_nang`
--
ALTER TABLE `ky_nang`
  ADD PRIMARY KEY (`skill_id`),
  ADD UNIQUE KEY `skill_name` (`skill_name`);

--
-- Chỉ mục cho bảng `lich_su_trang_thai_ung_tuyen`
--
ALTER TABLE `lich_su_trang_thai_ung_tuyen`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `FK_LichSu_UngTuyen` (`application_id`),
  ADD KEY `FK_LichSu_TaiKhoan` (`changed_by_user_id`);

--
-- Chỉ mục cho bảng `loai_hinh_lam_viec`
--
ALTER TABLE `loai_hinh_lam_viec`
  ADD PRIMARY KEY (`work_type_id`),
  ADD UNIQUE KEY `work_type_name` (`work_type_name`);

--
-- Chỉ mục cho bảng `luot_xem_cong_viec`
--
ALTER TABLE `luot_xem_cong_viec`
  ADD PRIMARY KEY (`view_id`),
  ADD KEY `FK_LuotXem_CongViec` (`job_id`),
  ADD KEY `FK_LuotXem_TaiKhoan` (`viewer_user_id`);

--
-- Chỉ mục cho bảng `ngon_ngu`
--
ALTER TABLE `ngon_ngu`
  ADD PRIMARY KEY (`language_id`),
  ADD UNIQUE KEY `language_name` (`language_name`);

--
-- Chỉ mục cho bảng `nha_tuyen_dung`
--
ALTER TABLE `nha_tuyen_dung`
  ADD PRIMARY KEY (`employer_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `tai_khoan`
--
ALTER TABLE `tai_khoan`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Chỉ mục cho bảng `ung_tuyen`
--
ALTER TABLE `ung_tuyen`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `UQ_UngTuyen_Job_CV` (`job_id`,`cv_id`),
  ADD KEY `FK_UngTuyen_CV` (`cv_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `cong_viec`
--
ALTER TABLE `cong_viec`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `cv`
--
ALTER TABLE `cv`
  MODIFY `cv_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT cho bảng `cv_chi_tiet`
--
ALTER TABLE `cv_chi_tiet`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `danh_muc_cv`
--
ALTER TABLE `danh_muc_cv`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `danh_muc_nghe`
--
ALTER TABLE `danh_muc_nghe`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT cho bảng `ho_so_ung_vien`
--
ALTER TABLE `ho_so_ung_vien`
  MODIFY `candidate_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `ky_nang`
--
ALTER TABLE `ky_nang`
  MODIFY `skill_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `lich_su_trang_thai_ung_tuyen`
--
ALTER TABLE `lich_su_trang_thai_ung_tuyen`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `loai_hinh_lam_viec`
--
ALTER TABLE `loai_hinh_lam_viec`
  MODIFY `work_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `luot_xem_cong_viec`
--
ALTER TABLE `luot_xem_cong_viec`
  MODIFY `view_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT cho bảng `ngon_ngu`
--
ALTER TABLE `ngon_ngu`
  MODIFY `language_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `nha_tuyen_dung`
--
ALTER TABLE `nha_tuyen_dung`
  MODIFY `employer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=154;

--
-- AUTO_INCREMENT cho bảng `tai_khoan`
--
ALTER TABLE `tai_khoan`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `ung_tuyen`
--
ALTER TABLE `ung_tuyen`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `cong_viec`
--
ALTER TABLE `cong_viec`
  ADD CONSTRAINT `FK_CongViec_DanhMucNghe` FOREIGN KEY (`category_id`) REFERENCES `danh_muc_nghe` (`category_id`),
  ADD CONSTRAINT `FK_CongViec_LoaiHinh` FOREIGN KEY (`work_type_id`) REFERENCES `loai_hinh_lam_viec` (`work_type_id`),
  ADD CONSTRAINT `FK_CongViec_NhaTuyenDung` FOREIGN KEY (`employer_id`) REFERENCES `nha_tuyen_dung` (`employer_id`);

--
-- Các ràng buộc cho bảng `cv`
--
ALTER TABLE `cv`
  ADD CONSTRAINT `FK_CV_UngVien` FOREIGN KEY (`candidate_id`) REFERENCES `ho_so_ung_vien` (`candidate_id`);

--
-- Các ràng buộc cho bảng `cv_chi_tiet`
--
ALTER TABLE `cv_chi_tiet`
  ADD CONSTRAINT `FK_CVChiTiet_CV` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`cv_id`),
  ADD CONSTRAINT `FK_CVChiTiet_DanhMuc` FOREIGN KEY (`item_id`) REFERENCES `danh_muc_cv` (`item_id`);

--
-- Các ràng buộc cho bảng `ho_so_ung_vien`
--
ALTER TABLE `ho_so_ung_vien`
  ADD CONSTRAINT `FK_HoSo_TaiKhoan` FOREIGN KEY (`user_id`) REFERENCES `tai_khoan` (`user_id`);

--
-- Các ràng buộc cho bảng `lich_su_trang_thai_ung_tuyen`
--
ALTER TABLE `lich_su_trang_thai_ung_tuyen`
  ADD CONSTRAINT `FK_LichSu_TaiKhoan` FOREIGN KEY (`changed_by_user_id`) REFERENCES `tai_khoan` (`user_id`),
  ADD CONSTRAINT `FK_LichSu_UngTuyen` FOREIGN KEY (`application_id`) REFERENCES `ung_tuyen` (`application_id`);

--
-- Các ràng buộc cho bảng `luot_xem_cong_viec`
--
ALTER TABLE `luot_xem_cong_viec`
  ADD CONSTRAINT `FK_LuotXem_CongViec` FOREIGN KEY (`job_id`) REFERENCES `cong_viec` (`job_id`),
  ADD CONSTRAINT `FK_LuotXem_TaiKhoan` FOREIGN KEY (`viewer_user_id`) REFERENCES `tai_khoan` (`user_id`);

--
-- Các ràng buộc cho bảng `nha_tuyen_dung`
--
ALTER TABLE `nha_tuyen_dung`
  ADD CONSTRAINT `FK_NhaTuyenDung_TaiKhoan` FOREIGN KEY (`user_id`) REFERENCES `tai_khoan` (`user_id`);

--
-- Các ràng buộc cho bảng `ung_tuyen`
--
ALTER TABLE `ung_tuyen`
  ADD CONSTRAINT `FK_UngTuyen_CV` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`cv_id`),
  ADD CONSTRAINT `FK_UngTuyen_CongViec` FOREIGN KEY (`job_id`) REFERENCES `cong_viec` (`job_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
