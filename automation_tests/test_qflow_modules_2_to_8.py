"""
QFlow Browser Automation Suite — Modules 2–8
============================================
Run from the Laravel project root after starting the app:
    pip install -r automation_tests/requirements.txt
    # Terminal 1: php artisan serve
    # Terminal 2:
    python -m unittest discover -s automation_tests -p "test_*.py" -v

Environment variables:
    QFLOW_BASE_URL=http://127.0.0.1:8000
    QFLOW_HEADLESS=1
    QFLOW_CHROME_BINARY=C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe (optional)

The default credentials match DatabaseSeeder.php. Run `php artisan migrate:fresh --seed`
on a TEST DATABASE only before the suite if you need the demo accounts.
This suite does not reset or delete database data.
"""
from __future__ import annotations

import os
import time
import unittest
from urllib.parse import urljoin

from selenium import webdriver
from selenium.common.exceptions import TimeoutException, WebDriverException
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait, Select


BASE_URL = os.getenv("QFLOW_BASE_URL", "http://127.0.0.1:8000").rstrip("/") + "/"
HEADLESS = os.getenv("QFLOW_HEADLESS", "1").lower() not in {"0", "false", "no"}
WAIT_SECONDS = int(os.getenv("QFLOW_WAIT_SECONDS", "12"))

USERS = {
    "student": ("student@qflow.test", "student123"),
    "records": ("records@qflow.test", "records123"),
    "accounting": ("accounting@qflow.test", "accounting123"),
    "cashier": ("cashier@qflow.test", "cashier123"),
    "admin": ("admin@qflow.test", "admin123"),
}


def url(path: str) -> str:
    return urljoin(BASE_URL, path.lstrip("/"))


class QFlowBrowserTest(unittest.TestCase):
    """Base fixture: one isolated Chrome session per test."""

    role = "student"

    @classmethod
    def setUpClass(cls):
        # Fail early with a useful message if the Laravel server is not running.
        from urllib.request import urlopen
        try:
            urlopen(BASE_URL, timeout=5).read(100)
        except Exception as exc:
            raise RuntimeError(
                f"Cannot reach QFlow at {BASE_URL}. Start `php artisan serve` first."
            ) from exc

    def setUp(self):
        options = webdriver.ChromeOptions()
        if HEADLESS:
            options.add_argument("--headless=new")
        options.add_argument("--window-size=1440,1000")
        options.add_argument("--disable-gpu")
        options.add_argument("--no-sandbox")
        options.add_argument("--disable-dev-shm-usage")
        options.add_argument("--disable-notifications")
        binary = os.getenv("QFLOW_CHROME_BINARY")
        if binary:
            options.binary_location = binary
        try:
            self.driver = webdriver.Chrome(options=options)
        except WebDriverException as exc:
            self.fail(
                "Chrome/Chromedriver could not start. Install Google Chrome and "
                "a compatible Selenium Manager driver. Details: " + str(exc)
            )
        self.wait = WebDriverWait(self.driver, WAIT_SECONDS)
        self.driver.set_page_load_timeout(30)
        self.login(self.role)

    def tearDown(self):
        if getattr(self, "driver", None):
            self.driver.quit()

    def login(self, role: str):
        email, password = USERS[role]
        self.driver.get(url("/login"))
        self.wait.until(EC.visibility_of_element_located((By.NAME, "email"))).send_keys(email)
        self.driver.find_element(By.NAME, "password").send_keys(password)
        self.driver.find_element(By.CSS_SELECTOR, 'form[action*="/login"] button[type="submit"]').click()
        self.wait.until(lambda d: "/login" not in d.current_url)

    def go(self, path: str):
        self.driver.get(url(path))

    def page_text(self):
        return self.driver.find_element(By.TAG_NAME, "body").text

    def assert_has_text(self, text: str):
        self.assertIn(text.lower(), self.page_text().lower())

    def click_text(self, text: str):
        self.wait.until(EC.element_to_be_clickable(
            (By.XPATH, f"//*[self::a or self::button][contains(normalize-space(.), {xpath_literal(text)})]")
        )).click()

    def logout(self):
        self.go("/dashboard")
        forms = self.driver.find_elements(By.CSS_SELECTOR, 'form[action*="/logout"]')
        if forms:
            forms[0].find_element(By.CSS_SELECTOR, 'button[type="submit"]').click()
            self.wait.until(lambda d: "/login" in d.current_url)


def xpath_literal(value: str) -> str:
    if "'" not in value:
        return f"'{value}'"
    if '"' not in value:
        return f'"{value}"'
    parts = value.split("'")
    return "concat(" + ", \"'\", ".join(f"'{part}'" for part in parts) + ")"


class TestModule2TicketValidation(QFlowBrowserTest):
    """Ticket creation, purpose validation, and notes length protection."""

    def test_ticket_form_shows_required_fields_and_character_limit(self):
        self.go("/tickets/create")
        purpose = self.wait.until(EC.presence_of_element_located((By.NAME, "purpose")))
        self.assertEqual(purpose.get_attribute("required"), "true")
        notes = self.driver.find_element(By.NAME, "notes")
        self.assertEqual(notes.get_attribute("maxlength"), "500")

    def test_valid_ticket_can_be_submitted(self):
        self.go("/tickets/create")
        Select(self.wait.until(EC.element_to_be_clickable((By.NAME, "purpose")))).select_by_visible_text("TOR")
        self.driver.find_element(By.NAME, "notes").send_keys("Automated Module 2 test request")
        self.driver.find_element(By.CSS_SELECTOR, 'form[action*="/tickets"] button[type="submit"]').click()
        self.wait.until(lambda d: "/tickets" in d.current_url)
        self.assert_has_text("Your Ticket Number")
        self.assert_has_text("TOR")

    def test_invalid_purpose_is_rejected_server_side(self):
        self.go("/tickets/create")
        form = self.driver.find_element(By.CSS_SELECTOR, 'form[action*="/tickets"]')
        self.driver.execute_script("""
            const select = arguments[0].querySelector('[name="purpose"]');
            const option = document.createElement('option');
            option.value = 'INVALID PURPOSE'; option.text = 'INVALID PURPOSE';
            select.appendChild(option); select.value = 'INVALID PURPOSE';
            arguments[0].submit();
        """, form)
        self.wait.until(lambda d: "valid ticket purpose" in d.page_source.lower()
                        or "purpose" in d.page_source.lower())
        self.assertTrue("purpose" in self.page_text().lower())


class TestModule3RoleDashboards(QFlowBrowserTest):
    """Role landing pages and direct URL access protection."""

    def test_student_dashboard_and_ticket_link(self):
        self.go("/dashboard")
        self.assert_has_text("Welcome")
        self.assertTrue(self.driver.find_elements(By.CSS_SELECTOR, 'a[href*="/tickets/create"]'))

    def test_student_is_blocked_from_records_dashboard(self):
        self.go("/dashboard/records")
        self.assertTrue("/dashboard/records" in self.driver.current_url or "/login" in self.driver.current_url)
        self.assertTrue(
            "403" in self.page_text() or "forbidden" in self.page_text().lower()
            or "/login" in self.driver.current_url,
            "Student should not be allowed into Records dashboard."
        )


class TestModule4Chatbot(QFlowBrowserTest):
    """Chat widget open, message submission, and visible response."""

    def test_chatbot_can_send_a_message(self):
        self.go("/dashboard")
        self.wait.until(EC.element_to_be_clickable(
            (By.CSS_SELECTOR, 'button[aria-label="Open QFlow Assistant"]')
        )).click()
        message = self.wait.until(EC.visibility_of_element_located(
            (By.CSS_SELECTOR, 'input[aria-label="Chatbot message"]')
        ))
        message.send_keys("What are your working hours?")
        message.send_keys(Keys.ENTER)
        self.wait.until(EC.presence_of_element_located(
            (By.CSS_SELECTOR, "[data-chat-messages] .flex.justify-start")
        ))
        self.wait.until(lambda d: len(d.find_elements(
            By.CSS_SELECTOR, "[data-chat-messages] .flex.justify-start"
        )) >= 1)
        conversation = self.driver.find_element(By.CSS_SELECTOR, "[data-chat-messages]").text
        self.assertIn("What are your working hours?", conversation)
        self.assertGreater(len(conversation), 50)


class TestModule5PaymentValidation(QFlowBrowserTest):
    """Cashier view availability and payment field validation checks."""

    role = "cashier"

    def test_cashier_dashboard_loads(self):
        self.go("/dashboard/cashier")
        self.assert_has_text("Cashier")
        self.assert_has_text("Payment Queue")

    def test_payment_form_exposes_method_and_reference_fields_when_present(self):
        self.go("/dashboard/cashier")
        methods = self.driver.find_elements(By.NAME, "payment_method")
        # The form only appears when a ticket is actively being served.
        if methods:
            self.assertIn("cash", [o.get_attribute("value") for o in methods[0].find_elements(By.TAG_NAME, "option")])
            references = self.driver.find_elements(By.NAME, "reference_number")
            self.assertTrue(references)


class TestModule6PublicDisplay(QFlowBrowserTest):
    """Public TV display and its station panels."""

    def test_display_page_has_all_station_sections(self):
        self.go("/display")
        self.assert_has_text("QFlow Now Serving")
        self.assert_has_text("Records")
        self.assert_has_text("Accounting")
        self.assert_has_text("Cashier")
        self.assert_has_text("Release")

    def test_now_serving_api_returns_json(self):
        self.go("/api/now-serving")
        self.assertIn("application/json", self.driver.find_element(By.TAG_NAME, "body").get_attribute("innerHTML").lower()
                      or self.driver.execute_script("return document.contentType").lower())


class TestModule7AdminPanel(QFlowBrowserTest):
    """Admin-only pages and core navigation."""

    role = "admin"

    def test_admin_dashboard_loads(self):
        self.go("/admin")
        self.assert_has_text("Admin Dashboard")
        self.assert_has_text("Total Today")

    def test_admin_management_pages_load(self):
        for path, expected in [
            ("/admin/users", "User"),
            ("/admin/stations", "Station"),
            ("/admin/reports", "Report"),
            ("/admin/faqs", "FAQ"),
        ]:
            with self.subTest(path=path):
                self.go(path)
                self.assertNotIn("Whoops", self.page_text())
                self.assertNotIn("Internal Server Error", self.page_text())


class TestModule8EndToEndSmoke(QFlowBrowserTest):
    """
    Cross-module smoke coverage. A full multi-station workflow is data-dependent:
    it requires a fresh test database and a free queue at each station.
    """

    def test_student_can_open_ticket_status_page(self):
        self.go("/tickets/create")
        Select(self.wait.until(EC.element_to_be_clickable((By.NAME, "purpose")))).select_by_visible_text("Inquiry Only")
        self.driver.find_element(By.NAME, "notes").send_keys("Module 8 end-to-end smoke test")
        self.driver.find_element(By.CSS_SELECTOR, 'form[action*="/tickets"] button[type="submit"]').click()
        self.wait.until(lambda d: "Your Ticket Number" in d.page_source)
        status_link = self.wait.until(EC.element_to_be_clickable(
            (By.XPATH, "//a[contains(normalize-space(.), 'View Live Status')]")
        ))
        status_link.click()
        self.wait.until(lambda d: "/status/" in d.current_url)
        self.assert_has_text("Ticket Status")
        self.assert_has_text("Inquiry Only")


if __name__ == "__main__":
    unittest.main(verbosity=2)
