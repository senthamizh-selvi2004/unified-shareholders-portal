#!/usr/bin/env python3
"""
PDF Document Generator for Consolidated Shareholders Service Portal.
Pure Python implementation with no third-party dependencies.
Generates an elegant, publication-quality PDF manual.
"""

import sys
import os
import re

# Standard Helvetica character metrics (in 1/1000th of an em)
HELVETICA_WIDTHS = {
    ' ': 278, '!': 278, '"': 355, '#': 556, '$': 556, '%': 889, '&': 667, '\'': 191,
    '(': 333, ')': 333, '*': 389, '+': 584, ',': 278, '-': 333, '.': 278, '/': 278,
    '0': 556, '1': 556, '2': 556, '3': 556, '4': 556, '5': 556, '6': 556, '7': 556,
    '8': 556, '9': 556, ':': 278, ';': 278, '<': 584, '=': 584, '>': 584, '?': 556,
    '@': 1015, 'A': 667, 'B': 667, 'C': 722, 'D': 722, 'E': 667, 'F': 611, 'G': 778,
    'H': 722, 'I': 278, 'J': 500, 'K': 667, 'L': 556, 'M': 833, 'N': 722, 'O': 778,
    'P': 667, 'Q': 778, 'R': 722, 'S': 667, 'T': 611, 'U': 722, 'V': 667, 'W': 944,
    'X': 667, 'Y': 667, 'Z': 611, '[': 278, '\\': 278, ']': 278, '^': 469, '_': 556,
    '`': 333, 'a': 556, 'b': 556, 'c': 500, 'd': 556, 'e': 556, 'f': 278, 'g': 556,
    'h': 556, 'i': 222, 'j': 222, 'k': 500, 'l': 222, 'm': 833, 'n': 556, 'o': 556,
    'p': 556, 'q': 556, 'r': 333, 's': 500, 't': 278, 'u': 556, 'v': 500, 'w': 722,
    'x': 500, 'y': 500, 'z': 500, '{': 334, '|': 260, '}': 334, '~': 584
}

def escape_pdf_text(text):
    text = text.replace('\\', '\\\\').replace('(', '\\(').replace(')', '\\)')
    # Replace non-ascii with closest equivalents
    clean = []
    for ch in text:
        if ord(ch) < 128:
            clean.append(ch)
        elif ch in ['\u2018', '\u2019']:
            clean.append("'")
        elif ch in ['\u201c', '\u201d']:
            clean.append('"')
        elif ch in ['\u2013', '\u2014']:
            clean.append('-')
        elif ch == '\u2022':
            clean.append('-')
        elif ch == '\u2265':
            clean.append('>=')
        elif ch == '\u2192':
            clean.append('->')
        else:
            clean.append('?')
    return "".join(clean)

def get_text_width(text, font_size, is_bold=False):
    total = 0
    multiplier = 1.08 if is_bold else 1.0
    for ch in text:
        w = HELVETICA_WIDTHS.get(ch, 550)
        total += (w * font_size / 1000.0) * multiplier
    return total

def wrap_text(text, max_width, font_size, is_bold=False):
    words = text.split(' ')
    lines = []
    current_line = []
    for word in words:
        trial = ' '.join(current_line + [word]) if current_line else word
        if get_text_width(trial, font_size, is_bold) <= max_width:
            current_line.append(word)
        else:
            if current_line:
                lines.append(' '.join(current_line))
                current_line = [word]
            else:
                lines.append(word)
                current_line = []
    if current_line:
        lines.append(' '.join(current_line))
    return lines or ['']


class PDFBuilder:
    def __init__(self, filename="document.pdf"):
        self.filename = filename
        self.width = 595.28   # A4 width in pt
        self.height = 841.89  # A4 height in pt
        self.margin_left = 48
        self.margin_right = 48
        self.margin_top = 54
        self.margin_bottom = 50
        self.usable_width = self.width - self.margin_left - self.margin_right
        
        self.pages = []  # list of commands (strings) per page
        self.current_page_ops = []
        self.cursor_y = self.height - self.margin_top
        
        # Color palette
        self.c_primary = (15/255, 23/255, 42/255)       # Slate 900
        self.c_brand = (2/255, 132/255, 199/255)        # Sky 600
        self.c_brand_dark = (3/255, 105/255, 161/255)   # Sky 700
        self.c_text = (51/255, 65/255, 85/255)          # Slate 700
        self.c_text_muted = (100/255, 116/255, 139/255) # Slate 500
        self.c_border = (226/255, 232/255, 240/255)     # Slate 200
        self.c_bg_light = (248/255, 250/255, 252/255)   # Slate 50
        self.c_callout_bg = (240/255, 249/255, 255/255) # Sky 50

    def new_page(self):
        if self.current_page_ops:
            self.pages.append(self.current_page_ops)
            self.current_page_ops = []
        self.cursor_y = self.height - self.margin_top

    def ensure_space(self, needed_pt):
        if self.cursor_y - needed_pt < self.margin_bottom:
            self.new_page()

    def set_fill_color(self, rgb):
        r, g, b = rgb
        self.current_page_ops.append(f"{r:.3f} {g:.3f} {b:.3f} rg")

    def set_stroke_color(self, rgb):
        r, g, b = rgb
        self.current_page_ops.append(f"{r:.3f} {g:.3f} {b:.3f} RG")

    def draw_rect(self, x, y, w, h, fill=True, stroke=False, line_width=1.0):
        self.current_page_ops.append(f"{line_width:.2f} w")
        op = "B" if (fill and stroke) else ("f" if fill else "S")
        self.current_page_ops.append(f"{x:.2f} {y:.2f} {w:.2f} {h:.2f} re {op}")

    def draw_line(self, x1, y1, x2, y2, line_width=0.75):
        self.current_page_ops.append(f"{line_width:.2f} w {x1:.2f} {y1:.2f} m {x2:.2f} {y2:.2f} l S")

    def render_text(self, text, x, y, font="F1", size=10, color=None):
        if color:
            self.set_fill_color(color)
        esc = escape_pdf_text(text)
        self.current_page_ops.append(f"BT /{font} {size} Tf {x:.2f} {y:.2f} Td ({esc}) Tj ET")

    # Document Elements
    def add_cover_header(self, title, subtitle, meta_items):
        self.ensure_space(140)
        # Header accent bar
        self.set_fill_color(self.c_primary)
        self.draw_rect(self.margin_left, self.cursor_y - 95, self.usable_width, 95, fill=True)
        
        # Left brand strip
        self.set_fill_color(self.c_brand)
        self.draw_rect(self.margin_left, self.cursor_y - 95, 6, 95, fill=True)
        
        # Text inside banner
        self.render_text(title, self.margin_left + 20, self.cursor_y - 35, font="F2", size=20, color=(1, 1, 1))
        self.render_text(subtitle, self.margin_left + 20, self.cursor_y - 58, font="F1", size=11, color=(224/255, 231/255, 255/255))
        
        # Meta badge tags
        meta_str = "  |  ".join(meta_items)
        self.render_text(meta_str, self.margin_left + 20, self.cursor_y - 80, font="F1", size=8.5, color=(148/255, 163/255, 184/255))
        
        self.cursor_y -= 115

    def add_heading1(self, text):
        self.ensure_space(45)
        self.cursor_y -= 14
        self.render_text(text, self.margin_left, self.cursor_y, font="F2", size=14, color=self.c_primary)
        self.cursor_y -= 4
        self.set_stroke_color(self.c_brand)
        self.draw_line(self.margin_left, self.cursor_y, self.margin_left + self.usable_width, self.cursor_y, line_width=1.5)
        self.cursor_y -= 12

    def add_heading2(self, text):
        self.ensure_space(32)
        self.cursor_y -= 10
        self.render_text(text, self.margin_left, self.cursor_y, font="F2", size=11.5, color=self.c_brand_dark)
        self.cursor_y -= 8

    def add_paragraph(self, text, bold_prefix="", font_size=9.5, space_below=8):
        full_text = (bold_prefix + " " + text).strip() if bold_prefix else text
        lines = wrap_text(full_text, self.usable_width, font_size)
        self.ensure_space(len(lines) * (font_size + 4) + space_below)
        
        for i, line in enumerate(lines):
            self.cursor_y -= (font_size + 3.5)
            # If there's a bold prefix on the first line
            if i == 0 and bold_prefix and line.startswith(bold_prefix):
                # Render bold prefix
                self.render_text(bold_prefix, self.margin_left, self.cursor_y, font="F2", size=font_size, color=self.c_primary)
                p_width = get_text_width(bold_prefix + " ", font_size, is_bold=True)
                rest = line[len(bold_prefix):].strip()
                self.render_text(rest, self.margin_left + p_width, self.cursor_y, font="F1", size=font_size, color=self.c_text)
            else:
                self.render_text(line, self.margin_left, self.cursor_y, font="F1", size=font_size, color=self.c_text)
        self.cursor_y -= space_below

    def add_bullet(self, bold_term, description, font_size=9.2):
        bullet_indent = 16
        text_width = self.usable_width - bullet_indent
        lead = f"{bold_term}: " if bold_term else ""
        lines = wrap_text(lead + description, text_width, font_size)
        self.ensure_space(len(lines) * (font_size + 3.5) + 4)
        
        for i, line in enumerate(lines):
            self.cursor_y -= (font_size + 3.5)
            if i == 0:
                # Bullet point circle or dash
                self.render_text("-", self.margin_left + 4, self.cursor_y, font="F2", size=font_size, color=self.c_brand)
                if bold_term and line.startswith(lead):
                    self.render_text(lead, self.margin_left + bullet_indent, self.cursor_y, font="F2", size=font_size, color=self.c_primary)
                    b_w = get_text_width(lead, font_size, is_bold=True)
                    rest = line[len(lead):]
                    self.render_text(rest, self.margin_left + bullet_indent + b_w, self.cursor_y, font="F1", size=font_size, color=self.c_text)
                else:
                    self.render_text(line, self.margin_left + bullet_indent, self.cursor_y, font="F1", size=font_size, color=self.c_text)
            else:
                self.render_text(line, self.margin_left + bullet_indent, self.cursor_y, font="F1", size=font_size, color=self.c_text)
        self.cursor_y -= 4

    def add_callout(self, title, text, font_size=9):
        lines = wrap_text(text, self.usable_width - 24, font_size)
        box_height = 24 + len(lines) * (font_size + 3.5)
        self.ensure_space(box_height + 12)
        
        self.cursor_y -= box_height
        box_y = self.cursor_y
        
        # Background
        self.set_fill_color(self.c_callout_bg)
        self.draw_rect(self.margin_left, box_y, self.usable_width, box_height, fill=True)
        # Left brand border
        self.set_fill_color(self.c_brand)
        self.draw_rect(self.margin_left, box_y, 4, box_height, fill=True)
        # Outline
        self.set_stroke_color(self.c_border)
        self.draw_rect(self.margin_left, box_y, self.usable_width, box_height, fill=False, stroke=True, line_width=0.5)
        
        # Title
        self.render_text(title, self.margin_left + 12, box_y + box_height - 15, font="F2", size=9.5, color=self.c_brand_dark)
        
        # Lines
        cur_text_y = box_y + box_height - 27
        for line in lines:
            self.render_text(line, self.margin_left + 12, cur_text_y, font="F1", size=font_size, color=self.c_text)
            cur_text_y -= (font_size + 3)
            
        self.cursor_y -= 10

    def add_table(self, headers, rows, col_widths, font_size=8.5):
        # Calculate total height needed for table headers and rows
        cell_padding_x = 6
        cell_padding_y = 5
        line_height = font_size + 3
        
        # Process all rows to determine height
        prepared_rows = []
        for row in rows:
            max_lines = 1
            wrapped_cells = []
            for col_idx, cell in enumerate(row):
                w = col_widths[col_idx] - (cell_padding_x * 2)
                c_lines = wrap_text(str(cell), w, font_size)
                max_lines = max(max_lines, len(c_lines))
                wrapped_cells.append(c_lines)
            row_height = max_lines * line_height + (cell_padding_y * 2)
            prepared_rows.append((wrapped_cells, row_height))
            
        # Header height
        header_height = line_height + (cell_padding_y * 2) + 2
        
        # Check space for at least header + first row
        first_row_h = prepared_rows[0][1] if prepared_rows else 20
        self.ensure_space(header_height + first_row_h + 10)
        
        # Draw header function
        def draw_header_bar():
            self.cursor_y -= header_height
            hy = self.cursor_y
            self.set_fill_color(self.c_primary)
            self.draw_rect(self.margin_left, hy, self.usable_width, header_height, fill=True)
            
            x_pos = self.margin_left
            for col_idx, h in enumerate(headers):
                tx = x_pos + cell_padding_x
                ty = hy + cell_padding_y + 2
                self.render_text(h, tx, ty, font="F2", size=font_size, color=(1, 1, 1))
                x_pos += col_widths[col_idx]
                
        draw_header_bar()
        
        # Draw rows
        for row_idx, (wrapped_cells, r_height) in enumerate(prepared_rows):
            if self.cursor_y - r_height < self.margin_bottom + 15:
                self.new_page()
                draw_header_bar()
                
            self.cursor_y -= r_height
            ry = self.cursor_y
            
            # Row background
            bg_col = (1, 1, 1) if (row_idx % 2 == 0) else self.c_bg_light
            self.set_fill_color(bg_col)
            self.draw_rect(self.margin_left, ry, self.usable_width, r_height, fill=True)
            
            # Row bottom border
            self.set_stroke_color(self.c_border)
            self.draw_line(self.margin_left, ry, self.margin_left + self.usable_width, ry, line_width=0.5)
            
            # Render cell texts
            x_pos = self.margin_left
            for col_idx, c_lines in enumerate(wrapped_cells):
                tx = x_pos + cell_padding_x
                ty = ry + r_height - cell_padding_y - line_height + 2
                is_bold_col = (col_idx == 0)
                font_name = "F2" if is_bold_col else "F1"
                font_color = self.c_primary if is_bold_col else self.c_text
                
                for line in c_lines:
                    self.render_text(line, tx, ty, font=font_name, size=font_size, color=font_color)
                    ty -= line_height
                    
                x_pos += col_widths[col_idx]
                
        # Outer table border
        self.cursor_y -= 8

    def finalize(self):
        if self.current_page_ops:
            self.pages.append(self.current_page_ops)
            self.current_page_ops = []
            
        total_pages = len(self.pages)
        
        # Add running header and footer to every page
        for p_idx, page_ops in enumerate(self.pages):
            page_num = p_idx + 1
            # Running header (pages > 1)
            if page_num > 1:
                header_y = self.height - self.margin_top + 16
                page_ops.append(f"0.059 0.090 0.165 rg BT /F2 8 Tf {self.margin_left:.2f} {header_y:.2f} Td (CONSOLIDATED SHAREHOLDERS SERVICE PORTAL - SYSTEM MANUAL) Tj ET")
                page_ops.append(f"0.886 0.910 0.941 RG 0.50 w {self.margin_left:.2f} {header_y - 4:.2f} m {self.width - self.margin_right:.2f} {header_y - 4:.2f} l S")
                
            # Running footer (all pages)
            footer_y = self.margin_bottom - 20
            page_ops.append(f"0.886 0.910 0.941 RG 0.50 w {self.margin_left:.2f} {footer_y + 14:.2f} m {self.width - self.margin_right:.2f} {footer_y + 14:.2f} l S")
            page_ops.append(f"0.392 0.455 0.545 rg BT /F1 8 Tf {self.margin_left:.2f} {footer_y:.2f} Td (Confidential & Proprietary - XAMPP / LAMP Multi-Tenant RTA Portal) Tj ET")
            
            p_text = f"Page {page_num} of {total_pages}"
            p_width = get_text_width(p_text, 8)
            p_x = self.width - self.margin_right - p_width
            page_ops.append(f"0.392 0.455 0.545 rg BT /F1 8 Tf {p_x:.2f} {footer_y:.2f} Td ({p_text}) Tj ET")

        # Compile PDF objects
        objects = []
        
        # 1: Catalog
        objects.append("<< /Type /Catalog /Pages 2 0 R >>")
        
        # 2: Pages container
        kids = " ".join([f"{3 + i*2} 0 R" for i in range(total_pages)])
        objects.append(f"<< /Type /Pages /Kids [{kids}] /Count {total_pages} >>")
        
        # Fonts
        # Font object indices:
        f1_idx = 3 + total_pages * 2
        f2_idx = f1_idx + 1
        
        # Generate Page and Content Stream objects
        for i in range(total_pages):
            content_idx = 4 + i*2
            page_obj = f"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {self.width:.2f} {self.height:.2f}] /Contents {content_idx} 0 R /Resources << /Font << /F1 {f1_idx} 0 R /F2 {f2_idx} 0 R >> >> >>"
            objects.append(page_obj)
            
            stream_body = "\n".join(self.pages[i]).encode('utf-8')
            content_obj = f"<< /Length {len(stream_body)} >>\nstream\n".encode('utf-8') + stream_body + b"\nendstream"
            objects.append(content_obj)
            
        # Font definitions
        objects.append("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>")
        objects.append("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>")
        
        # Assemble PDF file with correct byte offsets
        pdf_bytes = bytearray()
        pdf_bytes.extend(b"%PDF-1.4\n%\xe2\xe3\xcf\xd3\n")
        
        xref_offsets = []
        for i, obj in enumerate(objects):
            xref_offsets.append(len(pdf_bytes))
            obj_num = i + 1
            if isinstance(obj, str):
                pdf_bytes.extend(f"{obj_num} 0 obj\n{obj}\nendobj\n".encode('utf-8'))
            else:
                pdf_bytes.extend(f"{obj_num} 0 obj\n".encode('utf-8') + obj + b"\nendobj\n")
                
        startxref_offset = len(pdf_bytes)
        num_objects = len(objects) + 1
        
        pdf_bytes.extend(f"xref\n0 {num_objects}\n0000000000 65535 f \n".encode('utf-8'))
        for offset in xref_offsets:
            pdf_bytes.extend(f"{offset:010d} 00000 n \n".encode('utf-8'))
            
        pdf_bytes.extend(f"trailer\n<< /Size {num_objects} /Root 1 0 R >>\nstartxref\n{startxref_offset}\n%%EOF\n".encode('utf-8'))
        
        with open(self.filename, "wb") as f:
            f.write(pdf_bytes)
            
        print(f"[SUCCESS] PDF generated at: {self.filename} ({len(pdf_bytes):,} bytes, {total_pages} pages)")


def build_full_documentation(output_pdf_path):
    pdf = PDFBuilder(output_pdf_path)
    
    # Title / Cover Banner
    pdf.add_cover_header(
        title="Consolidated Shareholders Service Portal",
        subtitle="System Architecture, Technical Specification & Operations Guide",
        meta_items=["Platform: PHP 8.x / MySQL", "UI: Bento Grid Glassmorphism", "RTA Compliance Ready", "Release 2026.1"]
    )
    
    # Section 1: Executive Overview
    pdf.add_heading1("1. Executive Overview & Problem Solved")
    pdf.add_paragraph(
        "The Consolidated Shareholders Service Portal is an enterprise-grade investor relations and corporate registry portal "
        "designed for deployment on XAMPP, WAMP, and Linux LAMP environments. Retail investors in capital markets often hold equity "
        "across several independent corporations, requiring multiple logins across disparate Registrar and Transfer Agent (RTA) services. "
        "This platform consolidates all investor holdings under one verified master profile with real-time portfolio metrics, "
        "scrutineer-grade weighted e-voting, digital share certificates, and automated mobile phone price drop alerts."
    )
    
    pdf.add_callout(
        "Key Value Proposition",
        "Provides cross-company folio aggregation, calculating personalized share price drop impacts in real time. "
        "When market prices fluctuate, investors receive instant slide-down smartphone pushes, SMS simulator alerts, "
        "and email dispatches detailing their individual net worth changes."
    )
    
    # Section 2: Technical Architecture
    pdf.add_heading1("2. Technical Architecture & Stack")
    pdf.add_paragraph(
        "The application follows a clean MVC-adjacent layered architecture without cumbersome dependencies, ensuring maximum portability, "
        "instant local execution under Apache/PHP, and hardened security via prepared PDO statements and role guards."
    )
    
    tech_headers = ["Tier", "Technology / Framework", "Key Responsibilities"]
    tech_rows = [
        ["Backend Core", "PHP 7.4 / 8.x (Native PDO)", "Session management, 2FA guards, portfolio math, email & SMS triggers."],
        ["Database Layer", "MySQL 5.7+ / MariaDB", "ACID compliant relational schema, weighted ballot storage, audit logs."],
        ["Frontend UI", "CSS3 Bento Grid & Glassmorphism", "Responsive dashboard layout, smartphone push notification mockup."],
        ["Data Visualization", "Chart.js (Client-side)", "Interactive sector breakdown and equity allocation donut charts."],
        ["SMS & WhatsApp", "Twilio REST API & Simulator", "Dual-channel 6-digit OTP dispatch and share price drop broadcast."],
        ["Security", "BCRYPT Hashing & RBAC", "Encrypted passwords, tokenized OTP reset, SQL injection prevention."]
    ]
    pdf.add_table(tech_headers, tech_rows, [110, 150, 239])
    
    # Section 3: User Roles & Access Control
    pdf.add_heading1("3. System Actors & Authorization Matrix")
    pdf.add_paragraph(
        "The platform enforces strict Role-Based Access Control (RBAC) via session middleware (includes/auth.php), segregating "
        "the administrative command center from retail shareholder workspaces."
    )
    
    roles_headers = ["Module / Feature", "Registrar Admin (RTA)", "Verified Shareholder", "Pending Shareholder"]
    roles_rows = [
        ["Consolidated Portfolio", "Read-only global summary", "Full personal portfolio access", "Restricted portfolio access"],
        ["Digital Certificates", "Issue & allot certificates", "View & print certificates", "Locked pending verification"],
        ["Company Master & CMP", "Full create, edit, price drop", "Read-only market quotes", "Read-only market quotes"],
        ["Weighted E-Voting", "Create resolutions & audit", "Cast weighted ballot (1:1)", "Ineligible to vote"],
        ["KYC & Bank Mandate", "Approve / reject documents", "Update bank & PAN data", "Submit KYC documents"],
        ["Grievance Redressal", "Assign & reply to tickets", "Lodge & track tickets", "Lodge general inquiries"],
        ["Price Drop Push & SMS", "Trigger manual / CMP drop", "Receive live phone alerts", "Receive general notices"]
    ]
    pdf.add_table(roles_headers, roles_rows, [130, 120, 125, 124])
    
    # Section 4: Functional Modules Deep Dive
    pdf.add_heading1("4. Core Functional Modules")
    
    pdf.add_heading2("4.1 Unified Multi-Company Shareholder Portfolio")
    pdf.add_paragraph(
        "Aggregates equities held across multiple entities (e.g., Apex Tech, Horizon Energy, Titan Logistics) into a single Bento Grid. "
        "The engine computes total invested capital, current market valuation, and unrealized profit/loss percentage in real time. "
        "An asset allocation donut chart categorizes holdings by corporate sector, while printable digital stock certificates display "
        "ISIN, CIN, Master Folio, Certificate numbers, and official RTA verification seals."
    )
    
    pdf.add_heading2("4.2 Automated Price Drop Notification Engine")
    pdf.add_paragraph(
        "Whenever a company's Current Market Price (CMP) drops, the system executes an individualized impact formula for each investor:"
    )
    pdf.add_callout(
        "Individual Impact Formula",
        "Individual Loss Impact ($) = Number of Shares Held x (Previous CMP - Updated CMP)\n"
        "Example: Holding 450 shares in APEX when price drops -$24.50 yields an instant alert: 'Valuation decreased by -$11,025.00'."
    )
    pdf.add_bullet("Slide-Down Push Banner", "Animated smartphone notification slides from the top of the browser screen with audio chime.")
    pdf.add_bullet("Interactive Smartphone Receiver", "Persistent iPhone/Android simulator on every screen receives SMS text alerts in real time.")
    pdf.add_bullet("Background Polling Engine", "Polls api_notifications.php every 4.5s; admin price changes alert shareholders without refreshing.")
    pdf.add_bullet("Dual Delivery Channels", "Dispatches HTML emails and Twilio SMS/WhatsApp messages directly to registered mobile devices.")
    
    pdf.add_heading2("4.3 Two-Way Authentication (2FA) & Recovery Flow")
    pdf.add_bullet("Two-Way Login", "Guards access with password validation and 6-digit OTP verification dispatched to the user's phone.")
    pdf.add_bullet("Forgot Password Flow", "Three-factor recovery: (1) Email/Phone match, (2) One-time OTP verification, (3) Secure password reset.")
    pdf.add_bullet("Test Fill Capabilities", "Pre-seeded credential fills and 1-click test OTP auto-fill buttons for rapid local evaluation.")
    
    pdf.add_heading2("4.4 Scrutineer-Grade Weighted E-Voting")
    pdf.add_paragraph(
        "AGM/EGM shareholder governance requires scrutineer compliance. When casting votes on Ordinary or Special resolutions, "
        "the investor's ballot is weighted 1:1 by their exact number of allotted shares. Prevents double voting, records IP and timestamps, "
        "and presents live turnout percentages against legal statutory thresholds (Ordinary >50%, Special >=75%)."
    )
    
    pdf.add_heading2("4.5 Registrar of Companies (RTA) Command Center")
    pdf.add_bullet("KYC & Depository Approvals", "Inspect PAN cards, ID proofs, and bank mandates with one-click verification or rejection.")
    pdf.add_bullet("Share Allotment Ledger", "Allot new shares across registered corporations with auto-generated certificate serials.")
    pdf.add_bullet("Audit & Compliance Reports", "Generate official consolidated share registers and export voter turnout ledgers to CSV.")
    
    pdf.add_heading2("4.6 Two-Way Grievance Redressal & Direct Inquiries")
    pdf.add_paragraph(
        "Shareholders submit support tickets under categories such as Dividend Claims, Demat Conversions, and Address Updates. "
        "Registrar staff engage through a threaded chat conversation, updating ticket statuses from Open to Resolved."
    )
    
    # Section 5: Database Schema
    pdf.add_heading1("5. Database Schema & Data Models")
    pdf.add_paragraph(
        "The relational database (shareholder_portal_db) comprises 9 normalized tables with foreign keys and cascade rules:"
    )
    
    schema_headers = ["Table Name", "Primary Purpose", "Key Columns & Foreign Keys"]
    schema_rows = [
        ["users", "Master user profiles & credentials", "id, email, password, role (admin/shareholder), phone, kyc_status, bank_details"],
        ["password_reset_tokens", "2FA OTP token storage", "id, user_id (FK: users), phone, otp, expires_at, used_at"],
        ["companies", "Listed corporate issuers", "id, name, symbol, cin, isin, market_price, face_value, total_shares, sector"],
        ["share_holdings", "Allotted share ledgers", "id, user_id (FK), company_id (FK), folio_number, quantity, avg_buy_price, cert_no"],
        ["resolutions", "AGM/EGM voting agendas", "id, company_id (FK), title, resolution_type (Ordinary/Special), start/end_date"],
        ["votes", "Weighted ballot submissions", "id, resolution_id (FK), user_id (FK), vote_choice (FOR/AGAINST), shares_counted"],
        ["grievances", "Support complaint tickets", "id, user_id (FK), company_id (FK), ticket_number, category, status, priority"],
        ["grievance_messages", "Threaded grievance dialog", "id, grievance_id (FK), sender_id (FK), sender_role, message, attachment"],
        ["contact_messages", "Direct secretarial inquiries", "id, user_id (FK), company_id (FK), subject, message, reply, status"],
        ["notifications", "Price drop & SMS event log", "id, user_id (FK), company_id (FK), type, old/new_price, impact_value, status"]
    ]
    pdf.add_table(schema_headers, schema_rows, [115, 140, 244])
    
    # Section 6: File & Directory Structure
    pdf.add_heading1("6. Directory & Codebase Structure")
    dir_headers = ["Folder / File", "Architectural Role", "Key Files Included"]
    dir_rows = [
        ["/config", "Global configurations", "db.php (PDO connection), sms.php (Twilio gateway)"],
        ["/includes", "Core components & helpers", "auth.php (RBAC), functions.php, header.php, phone_notification_widget.php"],
        ["/auth", "Authentication & onboarding", "login.php, forgot_password.php, register.php, logout.php"],
        ["/admin", "Registrar Command Center", "index.php, companies.php, shareholders.php, holdings.php, voting.php, reports.php"],
        ["/shareholder", "Shareholder Portal", "index.php, portfolio.php, voting.php, notifications.php, grievances.php, profile.php"],
        ["/assets", "Frontend styling & scripts", "css/style.css (Bento grid), js/app.js (Chart.js & certificate printer)"],
        ["database.sql", "Full database migration", "Complete DDL schema, tables, foreign keys, and pre-seeded test accounts"]
    ]
    pdf.add_table(dir_headers, dir_rows, [100, 145, 254])
    
    # Section 7: Installation & Setup Guide
    pdf.add_heading1("7. Installation & Deployment Guide")
    pdf.add_bullet("1. Copy Project Folder", "Place shareholder_portal into /Applications/XAMPP/xamppfiles/htdocs/ (or C:\\xampp\\htdocs\\).")
    pdf.add_bullet("2. Start XAMPP Services", "Open XAMPP Control Panel and start both Apache Web Server and MySQL Database.")
    pdf.add_bullet("3. Import Database", "Visit http://localhost/phpmyadmin, create database shareholder_portal_db, and import database.sql.")
    pdf.add_bullet("4. Configure SMS (Optional)", "Set TWILIO_SID, TWILIO_AUTH_TOKEN, and SMS_GATEWAY=sms in your environment for live carrier SMS.")
    pdf.add_bullet("5. Launch Application", "Open your web browser and navigate to http://localhost/shareholder_portal.")
    
    # Section 8: Pre-Seeded Test Accounts
    pdf.add_heading1("8. Pre-Seeded Test Credentials")
    pdf.add_paragraph("The database includes pre-configured testing accounts with real multi-company holdings for immediate demonstration:")
    
    creds_headers = ["Role", "Login Email", "Password", "Seeded Test Profile"]
    creds_rows = [
        ["Registrar Admin", "admin@registrar.com", "admin123", "Central RTA Authority with master company & voting powers"],
        ["Verified Shareholder", "john.shareholder@gmail.com", "shareholder123", "Holds 450 APEX, 1,200 HREN, and 300 TGL shares. Verified KYC"],
        ["Pending Shareholder", "sarah.investor@gmail.com", "shareholder123", "Holds 150 APEX and 80 NEXUS shares. Pending PAN approval"],
        ["Verified Shareholder", "michael.chang@gmail.com", "shareholder123", "Holds 500 HREN and 650 TGL shares. Verified KYC"]
    ]
    pdf.add_table(creds_headers, creds_rows, [115, 145, 95, 144])
    
    pdf.add_callout(
        "Verification Tip",
        "Open two browser windows side-by-side: log into the Admin portal in Window 1 and into John Doe's shareholder portal in Window 2. "
        "Edit Apex Technologies market price downwards in Admin -> Companies. Within 4.5 seconds, John Doe's screen will chime, "
        "displaying the slide-down push alert and an incoming SMS on the simulated smartphone!"
    )
    
    pdf.finalize()

if __name__ == "__main__":
    out_path = sys.argv[1] if len(sys.argv) > 1 else "Shareholders_Portal_Documentation.pdf"
    build_full_documentation(out_path)
