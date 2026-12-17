#!/usr/bin/env python3
"""
MCA Project Report PDF Generator according to Rajiv Gandhi College of Engineering & Technology
(Pondicherry University) formatting guidelines.
Pure Python - No external dependencies.
"""

import sys
import os

# Accurate Times-Roman Character Widths (1/1000 em)
TIMES_WIDTHS = {
    ' ': 250, '!': 333, '"': 408, '#': 500, '$': 500, '%': 833, '&': 778, '\'': 180,
    '(': 333, ')': 333, '*': 500, '+': 564, ',': 250, '-': 333, '.': 250, '/': 278,
    '0': 500, '1': 500, '2': 500, '3': 500, '4': 500, '5': 500, '6': 500, '7': 500,
    '8': 500, '9': 500, ':': 278, ';': 278, '<': 564, '=': 564, '>': 564, '?': 444,
    '@': 921, 'A': 722, 'B': 667, 'C': 667, 'D': 722, 'E': 611, 'F': 556, 'G': 722,
    'H': 722, 'I': 333, 'J': 389, 'K': 722, 'L': 611, 'M': 889, 'N': 722, 'O': 722,
    'P': 556, 'Q': 722, 'R': 667, 'S': 556, 'T': 611, 'U': 722, 'V': 722, 'W': 944,
    'X': 722, 'Y': 722, 'Z': 611, '[': 333, '\\': 278, ']': 333, '^': 469, '_': 500,
    '`': 333, 'a': 444, 'b': 500, 'c': 444, 'd': 500, 'e': 444, 'f': 278, 'g': 500,
    'h': 500, 'i': 278, 'j': 278, 'k': 444, 'l': 278, 'm': 778, 'n': 500, 'o': 500,
    'p': 500, 'q': 500, 'r': 333, 's': 389, 't': 278, 'u': 500, 'v': 500, 'w': 722,
    'x': 500, 'y': 500, 'z': 444, '{': 333, '|': 200, '}': 333, '~': 541
}

def escape_pdf(text):
    text = text.replace('\\', '\\\\').replace('(', '\\(').replace(')', '\\)')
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

def str_width(text, size, is_bold=False):
    multiplier = 1.05 if is_bold else 1.0
    total = 0
    for ch in text:
        w = TIMES_WIDTHS.get(ch, 500)
        total += (w * size / 1000.0) * multiplier
    return total

def wrap(text, max_w, size, is_bold=False):
    words = text.split(' ')
    lines = []
    curr = []
    for word in words:
        trial = ' '.join(curr + [word]) if curr else word
        if str_width(trial, size, is_bold) <= max_w:
            curr.append(word)
        else:
            if curr:
                lines.append(' '.join(curr))
                curr = [word]
            else:
                lines.append(word)
                curr = []
    if curr:
        lines.append(' '.join(curr))
    return lines or ['']

def to_roman(n):
    mapping = [(1000, 'm'), (900, 'cm'), (500, 'd'), (400, 'cd'),
               (100, 'c'), (90, 'xc'), (50, 'l'), (40, 'xl'),
               (10, 'x'), (9, 'ix'), (5, 'v'), (4, 'iv'), (1, 'i')]
    res = ""
    for val, letter in mapping:
        while n >= val:
            res += letter
            n -= val
    return res


class MCAReportBuilder:
    def __init__(self, filename="MCA_Project_Report_Shareholders_Portal.pdf"):
        self.filename = filename
        self.width = 595.28   # A4 pt
        self.height = 841.89  # A4 pt
        # Margins: Left 35mm (~99.2pt), Right 20mm (~56.7pt), Top 20mm (~56.7pt), Bottom 20mm (~56.7pt)
        self.margin_left = 99.2
        self.margin_right = 56.7
        self.margin_top = 56.7
        self.margin_bottom = 56.7
        self.usable_width = self.width - self.margin_left - self.margin_right
        
        self.pages = []  # List of page operations
        self.page_types = [] # ('preliminary', num) or ('main', num) or ('none', 0)
        self.current_ops = []
        self.cursor_y = self.height - self.margin_top

    def start_page(self, page_type="main", page_num=1):
        if self.current_ops:
            self.pages.append(self.current_ops)
            self.current_ops = []
        self.cursor_y = self.height - self.margin_top
        self.page_types.append((page_type, page_num))

    def ensure_space(self, needed_pt):
        if self.cursor_y - needed_pt < self.margin_bottom + 10:
            last_type, last_num = self.page_types[-1]
            self.start_page(last_type, last_num + 1)

    def draw_text(self, text, x, y, font="F1", size=12, color=(0, 0, 0)):
        r, g, b = color
        esc = escape_pdf(text)
        self.current_ops.append(f"{r:.3f} {g:.3f} {b:.3f} rg BT /{font} {size} Tf {x:.2f} {y:.2f} Td ({esc}) Tj ET")

    def draw_centered_text(self, text, y, font="F1", size=12, color=(0, 0, 0)):
        is_bold = "Bold" in font or font == "F2"
        w = str_width(text, size, is_bold)
        x = (self.width - w) / 2.0
        self.draw_text(text, x, y, font=font, size=size, color=color)

    def draw_right_text(self, text, y, font="F1", size=10, color=(0, 0, 0)):
        is_bold = "Bold" in font or font == "F2"
        w = str_width(text, size, is_bold)
        x = self.width - self.margin_right - w
        self.draw_text(text, x, y, font=font, size=size, color=color)

    def draw_line(self, x1, y1, x2, y2, line_width=0.75):
        self.current_ops.append(f"0 0 0 RG {line_width:.2f} w {x1:.2f} {y1:.2f} m {x2:.2f} {y2:.2f} l S")

    def draw_rect(self, x, y, w, h, fill=False, stroke=True, line_width=0.75):
        self.current_ops.append(f"0 0 0 RG {line_width:.2f} w")
        op = "s" if stroke and not fill else ("f" if fill and not stroke else "b")
        self.current_ops.append(f"{x:.2f} {y:.2f} {w:.2f} {h:.2f} re {op}")

    # Standard College Chapter Heading format:
    # "The word CHAPTER without punctuation should be centered 50mm down from the top of the page.
    #  Two spaces below, the title of the chapter should be typed centrally in capital letters."
    def add_chapter_header(self, chapter_num, chapter_title):
        self.start_page("main", self.get_next_main_page_num())
        # 50mm down from top = 841.89 - 141.73 = 700.16 pt
        self.cursor_y = self.height - 141.73
        self.draw_centered_text(f"CHAPTER {chapter_num}", self.cursor_y, font="F2", size=14)
        self.cursor_y -= 22
        self.draw_centered_text(chapter_title.upper(), self.cursor_y, font="F2", size=14)
        self.cursor_y -= 32

    def get_next_main_page_num(self):
        main_nums = [num for ptype, num in self.page_types if ptype == "main"]
        return (max(main_nums) + 1) if main_nums else 1

    def get_next_prelim_page_num(self):
        pre_nums = [num for ptype, num in self.page_types if ptype == "preliminary"]
        return (max(pre_nums) + 1) if pre_nums else 1

    def add_section_header(self, num_str, title_str):
        self.ensure_space(38)
        self.cursor_y -= 10
        full_heading = f"{num_str}  {title_str.upper()}"
        self.draw_text(full_heading, self.margin_left, self.cursor_y, font="F2", size=12)
        self.cursor_y -= 16

    def add_subsection_header(self, num_str, title_str):
        self.ensure_space(32)
        self.cursor_y -= 8
        full_heading = f"{num_str}  {title_str}"
        self.draw_text(full_heading, self.margin_left, self.cursor_y, font="F2", size=11.5)
        self.cursor_y -= 14

    def add_paragraph(self, text, offset_first_line=True, size=11, line_spacing=1.35, space_below=10):
        # Guideline: first letter of paragraph offset 20mm (~56.7pt) inside from left margin
        offset_pt = 56.7 if offset_first_line else 0
        
        # Wrap taking into account first line indent
        words = text.split(' ')
        lines = []
        curr = []
        is_first = True
        
        for word in words:
            max_w = self.usable_width - (offset_pt if is_first else 0)
            trial = ' '.join(curr + [word]) if curr else word
            if str_width(trial, size, False) <= max_w:
                curr.append(word)
            else:
                if curr:
                    lines.append(' '.join(curr))
                    curr = [word]
                    is_first = False
                else:
                    lines.append(word)
                    curr = []
                    is_first = False
        if curr:
            lines.append(' '.join(curr))
            
        line_h = size * line_spacing
        self.ensure_space(len(lines) * line_h + space_below)
        
        for i, line in enumerate(lines):
            self.cursor_y -= line_h
            x = self.margin_left + (offset_pt if i == 0 else 0)
            self.draw_text(line, x, self.cursor_y, font="F1", size=size)
        self.cursor_y -= space_below

    def add_bullet(self, term, desc, size=10.5):
        indent = 20
        bullet_w = self.usable_width - indent
        lead = f"{term}: " if term else ""
        lines = wrap(lead + desc, bullet_w, size)
        line_h = size * 1.35
        self.ensure_space(len(lines) * line_h + 4)
        
        for i, line in enumerate(lines):
            self.cursor_y -= line_h
            if i == 0:
                self.draw_text("-", self.margin_left + 6, self.cursor_y, font="F2", size=size)
                if term and line.startswith(lead):
                    self.draw_text(lead, self.margin_left + indent, self.cursor_y, font="F2", size=size)
                    w_lead = str_width(lead, size, True)
                    rest = line[len(lead):]
                    self.draw_text(rest, self.margin_left + indent + w_lead, self.cursor_y, font="F1", size=size)
                else:
                    self.draw_text(line, self.margin_left + indent, self.cursor_y, font="F1", size=size)
            else:
                self.draw_text(line, self.margin_left + indent, self.cursor_y, font="F1", size=size)
        self.cursor_y -= 4

    def add_table(self, title, headers, rows, col_widths, size=9):
        # Guideline: Table caption above table, e.g. Table 2.1
        self.ensure_space(50)
        self.cursor_y -= 10
        self.draw_centered_text(title, self.cursor_y, font="F2", size=10)
        self.cursor_y -= 12
        
        cell_pad_x = 4
        cell_pad_y = 4
        line_h = size + 3
        
        # Format rows
        prep_rows = []
        for r in rows:
            max_l = 1
            w_cells = []
            for c_idx, cell in enumerate(r):
                c_w = col_widths[c_idx] - (cell_pad_x * 2)
                cls = wrap(str(cell), c_w, size)
                max_l = max(max_l, len(cls))
                w_cells.append(cls)
            r_h = max_l * line_h + (cell_pad_y * 2)
            prep_rows.append((w_cells, r_h))
            
        header_h = line_h + (cell_pad_y * 2)
        
        def render_header():
            self.cursor_y -= header_h
            hy = self.cursor_y
            self.draw_rect(self.margin_left, hy, self.usable_width, header_h, fill=False, stroke=True, line_width=1.0)
            cur_x = self.margin_left
            for c_idx, h in enumerate(headers):
                tx = cur_x + cell_pad_x
                ty = hy + cell_pad_y + 1
                self.draw_text(h, tx, ty, font="F2", size=size)
                cur_x += col_widths[c_idx]
                if c_idx < len(headers) - 1:
                    self.draw_line(cur_x, hy, cur_x, hy + header_h, line_width=0.5)

        render_header()
        
        for r_idx, (w_cells, r_h) in enumerate(prep_rows):
            if self.cursor_y - r_h < self.margin_bottom + 15:
                self.start_page(self.page_types[-1][0], self.page_types[-1][1] + 1)
                self.draw_centered_text(f"{title} (continued)", self.cursor_y - 12, font="F2", size=10)
                self.cursor_y -= 22
                render_header()
                
            self.cursor_y -= r_h
            ry = self.cursor_y
            self.draw_rect(self.margin_left, ry, self.usable_width, r_h, fill=False, stroke=True, line_width=0.5)
            
            cur_x = self.margin_left
            for c_idx, cls in enumerate(w_cells):
                tx = cur_x + cell_pad_x
                ty = ry + r_h - cell_pad_y - line_h + 1
                font_name = "F2" if (c_idx == 0) else "F1"
                for l in cls:
                    self.draw_text(l, tx, ty, font=font_name, size=size)
                    ty -= line_h
                cur_x += col_widths[c_idx]
                if c_idx < len(headers) - 1:
                    self.draw_line(cur_x, ry, cur_x, ry + r_h, line_width=0.5)
        self.cursor_y -= 12

    def finalize(self):
        if self.current_ops:
            self.pages.append(self.current_ops)
            self.current_ops = []
            
        total_pages = len(self.pages)
        
        # Add Page numbers according to MCA College specification:
        # "All pages numbers (whether it be in Roman or Arabic numbers) should be typed without punctuation 
        # on the upper right hand corner 20mm from top with the last digit in line with the right hand margin. 
        # The preliminary pages of the project report (such as Title page, Acknowledgement, Table of Contents etc.) 
        # should be numbered in lower case Roman numerals. The title page will be numbered as (i) but this should not be typed. 
        # The page immediately following the title page shall be numbered (ii)... Pages of main text starting with Chapter 1 consecutively Arabic."
        
        for i, ops in enumerate(self.pages):
            ptype, pnum = self.page_types[i]
            if ptype == "preliminary":
                if pnum > 1: # Title page is i, but not typed
                    rom_str = to_roman(pnum)
                    # 20mm from top = 841.89 - 56.7 = 785.19 pt
                    py = self.height - 56.7
                    w = str_width(rom_str, 11)
                    px = self.width - self.margin_right - w
                    ops.append(f"0 0 0 rg BT /F1 11 Tf {px:.2f} {py:.2f} Td ({rom_str}) Tj ET")
            elif ptype == "main":
                num_str = str(pnum)
                py = self.height - 56.7
                w = str_width(num_str, 11)
                px = self.width - self.margin_right - w
                ops.append(f"0 0 0 rg BT /F1 11 Tf {px:.2f} {py:.2f} Td ({num_str}) Tj ET")
                
        # Build PDF stream
        objects = []
        objects.append("<< /Type /Catalog /Pages 2 0 R >>")
        kids = " ".join([f"{3 + i*2} 0 R" for i in range(total_pages)])
        objects.append(f"<< /Type /Pages /Kids [{kids}] /Count {total_pages} >>")
        
        f1_idx = 3 + total_pages * 2
        f2_idx = f1_idx + 1
        f3_idx = f1_idx + 2
        
        for i in range(total_pages):
            c_idx = 4 + i*2
            p_obj = f"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {self.width:.2f} {self.height:.2f}] /Contents {c_idx} 0 R /Resources << /Font << /F1 {f1_idx} 0 R /F2 {f2_idx} 0 R /F3 {f3_idx} 0 R >> >> >>"
            objects.append(p_obj)
            
            body = "\n".join(self.pages[i]).encode('utf-8')
            c_stream = f"<< /Length {len(body)} >>\nstream\n".encode('utf-8') + body + b"\nendstream"
            objects.append(c_stream)
            
        objects.append("<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman >>")
        objects.append("<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold >>")
        objects.append("<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic >>")
        
        raw = bytearray()
        raw.extend(b"%PDF-1.4\n%\xe2\xe3\xcf\xd3\n")
        offsets = []
        for i, obj in enumerate(objects):
            offsets.append(len(raw))
            obj_num = i + 1
            if isinstance(obj, str):
                raw.extend(f"{obj_num} 0 obj\n{obj}\nendobj\n".encode('utf-8'))
            else:
                raw.extend(f"{obj_num} 0 obj\n".encode('utf-8') + obj + b"\nendobj\n")
        sxref = len(raw)
        num_objs = len(objects) + 1
        raw.extend(f"xref\n0 {num_objs}\n0000000000 65535 f \n".encode('utf-8'))
        for off in offsets:
            raw.extend(f"{off:010d} 00000 n \n".encode('utf-8'))
        raw.extend(f"trailer\n<< /Size {num_objs} /Root 1 0 R >>\nstartxref\n{sxref}\n%%EOF\n".encode('utf-8'))
        
        with open(self.filename, "wb") as f:
            f.write(raw)
        print(f"[OK] Report generated at: {self.filename} ({len(raw):,} bytes, {total_pages} pages)")


def generate_full_mca_report(output_path):
    doc = MCAReportBuilder(output_path)
    
    # =========================================================================
    # PRELIMINARY PAGE (i): Title / Cover Page (Specimen Page 6 & 7)
    # =========================================================================
    doc.start_page("preliminary", 1)
    
    y = 730
    doc.draw_centered_text("CONSOLIDATED SHAREHOLDERS SERVICE PORTAL", y, font="F2", size=16)
    y -= 22
    doc.draw_centered_text("WITH REAL-TIME SHARE PRICE DROP ALERTS", y, font="F2", size=14)
    y -= 20
    doc.draw_centered_text("AND PROPORTIONAL WEIGHTED E-VOTING", y, font="F2", size=14)
    
    y -= 50
    doc.draw_centered_text("A MINI PROJECT REPORT", y, font="F2", size=14)
    
    y -= 45
    doc.draw_centered_text("Submitted by", y, font="F3", size=13)
    y -= 24
    doc.draw_centered_text("[NAME OF THE CANDIDATE]", y, font="F2", size=15)
    y -= 20
    doc.draw_centered_text("Reg NO: [XXXXXXXX]", y, font="F2", size=13)
    
    y -= 50
    doc.draw_centered_text("in partial fulfillment for the award of the degree", y, font="F3", size=13)
    y -= 20
    doc.draw_centered_text("of", y, font="F3", size=13)
    y -= 24
    doc.draw_centered_text("MASTER OF COMPUTER APPLICATIONS", y, font="F2", size=15)
    
    y -= 35
    doc.draw_centered_text("PONDICHERRY UNIVERSITY", y, font="F2", size=14)
    
    # College Seal Frame Placeholder
    y -= 60
    doc.draw_rect(doc.width/2 - 40, y - 10, 80, 50, fill=False, stroke=True, line_width=1)
    doc.draw_centered_text("[ COLLEGE LOGO ]", y + 15, font="F2", size=9)
    
    y -= 35
    doc.draw_centered_text("DEPARTMENT OF COMPUTER APPLICATIONS", y, font="F2", size=12)
    y -= 20
    doc.draw_centered_text("RAJIV GANDHI COLLEGE OF ENGINEERING AND TECHNOLOGY", y, font="F2", size=13)
    y -= 16
    doc.draw_centered_text("(Approved by AICTE and Affiliated to Pondicherry University)", y, font="F1", size=10)
    y -= 15
    doc.draw_centered_text("Accredited with 'A+' Grade in Cycle-II by NAAC", y, font="F1", size=10)
    y -= 16
    doc.draw_centered_text("PONDICHERRY-607 403", y, font="F2", size=11)
    y -= 28
    doc.draw_centered_text("DECEMBER 2025 / MARCH 2026", y, font="F2", size=12)
    
    # =========================================================================
    # PRELIMINARY PAGE (ii): Bonafide Certificate (Specimen Page 8)
    # =========================================================================
    doc.start_page("preliminary", 2)
    
    y = 730
    doc.draw_centered_text("RAJIV GANDHI COLLEGE OF ENGINEERING AND", y, font="F2", size=15)
    y -= 20
    doc.draw_centered_text("TECHNOLOGY", y, font="F2", size=15)
    y -= 18
    doc.draw_centered_text("(Approved by AICTE and Affiliated to Pondicherry University)", y, font="F1", size=11)
    y -= 16
    doc.draw_centered_text("Accredited with 'A+' Grade in Cycle-II by NAAC", y, font="F1", size=11)
    y -= 16
    doc.draw_centered_text("PONDICHERRY-607 403", y, font="F2", size=12)
    y -= 22
    doc.draw_centered_text("DEPARTMENT OF COMPUTER APPLICATIONS", y, font="F2", size=13)
    
    y -= 45
    doc.draw_centered_text("BONAFIDE CERTIFICATE", y, font="F2", size=15)
    
    # Certificate Text (Guideline: Times New Roman 14, double spacing)
    y -= 40
    cert_text = (
        "Certified that this project report titled \"CONSOLIDATED SHAREHOLDERS SERVICE "
        "PORTAL WITH REAL-TIME SHARE PRICE DROP ALERTS AND PROPORTIONAL WEIGHTED E-VOTING\" "
        "is the bonafide work of \"[NAME OF THE CANDIDATE]\" (Reg. No: [XXXXXXXX]) who carried out the "
        "project work under my supervision in partial fulfillment of Post Graduate degree of "
        "MASTER OF COMPUTER APPLICATIONS in Rajiv Gandhi College of Engineering and "
        "Technology, Pondicherry, during the academic year 2025-2026."
    )
    doc.cursor_y = y
    doc.add_paragraph(cert_text, offset_first_line=True, size=12, line_spacing=1.8, space_below=50)
    
    # Signatures
    sig_y = doc.cursor_y - 20
    doc.draw_text("SUPERVISOR", doc.margin_left, sig_y + 16, font="F2", size=11)
    doc.draw_text("[Supervisor Name]", doc.margin_left, sig_y, font="F1", size=11)
    doc.draw_text("Assistant Professor", doc.margin_left, sig_y - 14, font="F1", size=10)
    doc.draw_text("Department of Computer Applications", doc.margin_left, sig_y - 28, font="F1", size=10)
    doc.draw_text("RGCE&T, Pondicherry", doc.margin_left, sig_y - 42, font="F1", size=10)
    
    right_x = doc.width - doc.margin_right - 180
    doc.draw_text("HEAD OF THE DEPARTMENT", right_x, sig_y + 16, font="F2", size=11)
    doc.draw_text("[HOD Name]", right_x, sig_y, font="F1", size=11)
    doc.draw_text("Department of Computer Applications", right_x, sig_y - 14, font="F1", size=10)
    doc.draw_text("RGCE&T, Pondicherry", right_x, sig_y - 28, font="F1", size=10)
    
    sub_y = sig_y - 95
    doc.draw_text("Submitted for the University Examination held on: ------------------------", doc.margin_left, sub_y, font="F1", size=11)
    
    exam_y = sub_y - 45
    doc.draw_text("Internal Examiner", doc.margin_left, exam_y, font="F2", size=11)
    doc.draw_text("External Examiner", right_x + 40, exam_y, font="F2", size=11)
    
    # =========================================================================
    # PRELIMINARY PAGE (iii): Acknowledgement
    # =========================================================================
    doc.start_page("preliminary", 3)
    y = 740
    doc.draw_centered_text("ACKNOWLEDGEMENT", y, font="F2", size=14)
    doc.cursor_y = y - 40
    
    doc.add_paragraph(
        "I express my deep gratitude to our esteemed Principal and the Management of Rajiv Gandhi "
        "College of Engineering and Technology for providing state-of-the-art computational infrastructure "
        "and an inspiring learning environment to undertake this project.",
        offset_first_line=True, size=11.5, line_spacing=1.6
    )
    doc.add_paragraph(
        "I avail this opportunity to express my profound reverence and heartfelt gratitude to our Head of "
        "the Department of Computer Applications, for continuous encouragement, visionary leadership, "
        "and invaluable academic support throughout the curriculum.",
        offset_first_line=True, size=11.5, line_spacing=1.6
    )
    doc.add_paragraph(
        "I am immensely indebted to my Project Supervisor, for the invaluable mentorship, perceptive guidance, "
        "constructive feedback, and sustained patience that steered this project towards triumphant realization.",
        offset_first_line=True, size=11.5, line_spacing=1.6
    )
    doc.add_paragraph(
        "Lastly, I extend my profound appreciation to my family and peers whose unswerving encouragement and moral "
        "sustenance bolstered my endeavors throughout the MCA program.",
        offset_first_line=True, size=11.5, line_spacing=1.6
    )
    
    doc.cursor_y -= 40
    doc.draw_right_text("[NAME OF THE CANDIDATE]", doc.cursor_y, font="F2", size=11)
    doc.draw_right_text("Reg No: [XXXXXXXX]", doc.cursor_y - 16, font="F1", size=11)

    # =========================================================================
    # PRELIMINARY PAGE (iv): Abstract (Specimen requirement: 1 page synopsis, 12pt TNR, double spacing)
    # =========================================================================
    doc.start_page("preliminary", 4)
    y = 740
    doc.draw_centered_text("ABSTRACT", y, font="F2", size=14)
    doc.cursor_y = y - 40
    
    doc.add_paragraph(
        "In modern capital market ecosystems, equity investors routinely maintain shareholdings across multiple corporate entities. "
        "However, existing registrar management architectures remain deeply siloed, forcing retail investors to navigate multiple disjointed "
        "Registrar and Transfer Agent (RTA) portals. Crucially, contemporary investor systems fail to proactively alert shareholders "
        "when sudden intraday or interday market price crashes occur, leading to unmitigated capital erosion. Furthermore, conventional "
        "proxy voting mechanisms at Annual General Meetings (AGMs) frequently suffer from opaque ballot tallying and lack "
        "automated proportional shareholding weighting.",
        offset_first_line=True, size=11.5, line_spacing=1.75, space_below=14
    )
    doc.add_paragraph(
        "To surmount these operational deficiencies, the 'Consolidated Shareholders Service Portal' is conceptualized and engineered "
        "as an enterprise-grade web platform utilizing PHP 8.x, MySQL, and a responsive Bento Grid design architecture. The platform "
        "aggregates multi-company share registries under a unified authenticated profile, providing instant cross-company portfolio "
        "valuations, unrealized profit and loss analytics, and downloadable official digital share certificates stamped with ISIN and CIN identifiers.",
        offset_first_line=True, size=11.5, line_spacing=1.75, space_below=14
    )
    doc.add_paragraph(
        "The system incorporates three major technological novelties: (1) An automated Real-Time Share Price Drop Impact Calculation Engine "
        "that instantly computes individualized portfolio losses and broadcasts live slide-down browser pushes alongside SMS alerts to the investor's "
        "registered phone via background AJAX polling; (2) A Scrutineer-Grade Proportional Weighted E-Voting Module that strictly weights ballots "
        "in direct proportion to certified share volume (1 share = 1 vote power) on Ordinary and Special corporate resolutions; and (3) An integrated "
        "Two-Way Authentication (2FA) and self-service credential recovery subsystem backed by encrypted time-bound OTP tokens.",
        offset_first_line=True, size=11.5, line_spacing=1.75, space_below=14
    )
    doc.add_paragraph(
        "Extensive verification validates that the portal guarantees sub-second query latency, strict transactional atomicity, robust "
        "RBAC access protection, and adherence to regulatory compliance frameworks.",
        offset_first_line=True, size=11.5, line_spacing=1.75
    )

    # =========================================================================
    # PRELIMINARY PAGE (v): Table of Contents
    # =========================================================================
    doc.start_page("preliminary", 5)
    y = 740
    doc.draw_centered_text("TABLE OF CONTENTS", y, font="F2", size=14)
    doc.cursor_y = y - 30
    
    # TOC Header
    toc_y = doc.cursor_y
    doc.draw_text("CHAPTER NO.", doc.margin_left, toc_y, font="F2", size=10)
    doc.draw_text("TITLE", doc.margin_left + 90, toc_y, font="F2", size=10)
    doc.draw_right_text("PAGE NO.", toc_y, font="F2", size=10)
    doc.cursor_y -= 14
    doc.draw_line(doc.margin_left, doc.cursor_y, doc.width - doc.margin_right, doc.cursor_y, line_width=0.75)
    doc.cursor_y -= 12
    
    toc_items = [
        ("", "ACKNOWLEDGEMENT", "iii"),
        ("", "ABSTRACT", "iv"),
        ("", "LIST OF TABLES", "vii"),
        ("", "LIST OF FIGURES", "viii"),
        ("", "LIST OF SYMBOLS & ABBREVIATIONS", "ix"),
        ("1", "INTRODUCTION", "1"),
        ("1.1", "About the Project", "1"),
        ("1.2", "Objectives of the System", "2"),
        ("1.3", "Scope and Target Stakeholders", "2"),
        ("2", "SYSTEM REQUIREMENTS", "3"),
        ("2.1", "Hardware Requirements", "3"),
        ("2.2", "Software Requirements", "3"),
        ("2.3", "Technologies Used", "4"),
        ("2.4", "Database Specifications", "4"),
        ("3", "ABOUT THE SOFTWARE", "5"),
        ("3.1", "PHP (Hypertext Preprocessor) 8.x Architecture", "5"),
        ("3.2", "MySQL Relational Database Management System", "6"),
        ("3.3", "Apache Web Server and XAMPP Environment", "7"),
        ("3.4", "Bento Grid UI, Tailwind CSS and Chart.js", "7"),
        ("3.5", "Twilio Communication Gateway & REST API", "8"),
        ("4", "PROBLEM DEFINITION AND PROPOSAL", "9"),
        ("4.1", "Introduction", "9"),
        ("4.2", "Existing System and Limitations", "9"),
        ("4.3", "Proposed System and Advantages", "10"),
        ("4.4", "Algorithms and Methodology", "11"),
        ("4.4.1", "Real-Time Price Drop Impact Calculation Algorithm", "11"),
        ("4.4.2", "Proportional Weighted E-Voting Algorithm", "12"),
        ("4.4.3", "Two-Way Authentication & Recovery Flow", "13"),
        ("4.5", "Feasibility Study", "14"),
        ("4.5.1", "Operational Feasibility", "14"),
        ("4.5.2", "Technical Feasibility", "14"),
        ("4.5.3", "Economical Feasibility", "15")
    ]
    
    for ch_no, title, pg in toc_items:
        is_main = ch_no.isdigit() or ch_no == ""
        font_name = "F2" if is_main else "F1"
        f_size = 10 if is_main else 9.5
        y_pos = doc.cursor_y
        
        doc.draw_text(ch_no, doc.margin_left, y_pos, font=font_name, size=f_size)
        x_title = doc.margin_left + (90 if is_main else 105)
        doc.draw_text(title, x_title, y_pos, font=font_name, size=f_size)
        doc.draw_right_text(pg, y_pos, font=font_name, size=f_size)
        doc.cursor_y -= 15

    # TOC Page 2
    doc.start_page("preliminary", 6)
    y = 740
    doc.cursor_y = y
    doc.draw_text("CHAPTER NO.", doc.margin_left, doc.cursor_y, font="F2", size=10)
    doc.draw_text("TITLE", doc.margin_left + 90, doc.cursor_y, font="F2", size=10)
    doc.draw_right_text("PAGE NO.", doc.cursor_y, font="F2", size=10)
    doc.cursor_y -= 14
    doc.draw_line(doc.margin_left, doc.cursor_y, doc.width - doc.margin_right, doc.cursor_y, line_width=0.75)
    doc.cursor_y -= 12
    
    toc_items_2 = [
        ("5", "SYSTEM DESIGN", "16"),
        ("5.1", "Introduction", "16"),
        ("5.2", "System Architecture", "16"),
        ("5.3", "Module Description", "17"),
        ("5.3.1", "Authentication & Security Module", "17"),
        ("5.3.2", "Consolidated Portfolio & Certificate Module", "18"),
        ("5.3.3", "Real-Time Mobile Drop Notification Engine", "18"),
        ("5.3.4", "Proportional Weighted E-Voting Module", "19"),
        ("5.3.5", "Registrar / RTA Command & Allotment Center", "19"),
        ("5.3.6", "Grievance Redressal & Helpdesk Module", "20"),
        ("5.4", "UML Diagrams & Workflows", "20"),
        ("5.4.1", "Use Case Diagram Description", "20"),
        ("5.4.2", "Class Diagram & Entity Relationships", "21"),
        ("5.4.3", "Workflow & Sequence Representation", "22"),
        ("5.5", "Data Dictionary", "23"),
        ("6", "IMPLEMENTATION", "26"),
        ("6.1", "Introduction", "26"),
        ("6.2", "Two-Factor Security & Session Middleware", "26"),
        ("6.3", "Dynamic Share Price Drop Detection & Broadcast", "27"),
        ("6.4", "Weighted E-Voting & Scrutineer Aggregation Logic", "28"),
        ("7", "TESTING", "29"),
        ("7.1", "Introduction", "29"),
        ("7.2", "Testing Strategies", "29"),
        ("7.3", "Test Procedures", "30"),
        ("7.4", "Test Cases and Output", "30"),
        ("7.5", "Integration Testing", "33"),
        ("8", "CONCLUSION AND FUTURE ENHANCEMENT", "34"),
        ("8.1", "Conclusion", "34"),
        ("8.2", "Future Enhancements", "35"),
        ("", "APPENDICES", "36"),
        ("APP 1", "Database Schema & Table Creation Scripts", "36"),
        ("APP 2", "Application User Interface Screenshots", "41"),
        ("", "REFERENCES", "45")
    ]
    
    for ch_no, title, pg in toc_items_2:
        is_main = ch_no.isdigit() or ch_no == ""
        font_name = "F2" if is_main else "F1"
        f_size = 10 if is_main else 9.5
        y_pos = doc.cursor_y
        doc.draw_text(ch_no, doc.margin_left, y_pos, font=font_name, size=f_size)
        x_title = doc.margin_left + (90 if is_main else 105)
        doc.draw_text(title, x_title, y_pos, font=font_name, size=f_size)
        doc.draw_right_text(pg, y_pos, font=font_name, size=f_size)
        doc.cursor_y -= 15

    # =========================================================================
    # PRELIMINARY PAGE (vii): List of Tables
    # =========================================================================
    doc.start_page("preliminary", 7)
    y = 740
    doc.draw_centered_text("LIST OF TABLES", y, font="F2", size=14)
    doc.cursor_y = y - 35
    
    doc.draw_text("TABLE NO.", doc.margin_left, doc.cursor_y, font="F2", size=10)
    doc.draw_text("TITLE", doc.margin_left + 80, doc.cursor_y, font="F2", size=10)
    doc.draw_right_text("PAGE NO.", doc.cursor_y, font="F2", size=10)
    doc.cursor_y -= 14
    doc.draw_line(doc.margin_left, doc.cursor_y, doc.width - doc.margin_right, doc.cursor_y, line_width=0.75)
    doc.cursor_y -= 14
    
    tables_list = [
        ("Table 2.1", "Hardware Specification Matrix", "3"),
        ("Table 2.2", "Software & Platform Stack", "4"),
        ("Table 4.1", "Comparison between Existing and Proposed System", "10"),
        ("Table 4.2", "Sample Price Drop Impact Computation Example", "12"),
        ("Table 5.1", "Data Dictionary - Users Table (`users`)", "23"),
        ("Table 5.2", "Data Dictionary - Companies Table (`companies`)", "23"),
        ("Table 5.3", "Data Dictionary - Share Holdings Table (`share_holdings`)", "24"),
        ("Table 5.4", "Data Dictionary - Resolutions Table (`resolutions`)", "24"),
        ("Table 5.5", "Data Dictionary - Votes Table (`votes`)", "25"),
        ("Table 5.6", "Data Dictionary - Notifications Table (`notifications`)", "25"),
        ("Table 7.1", "Comprehensive System Test Cases and Validation Output", "31"),
        ("Table 7.2", "Security & Concurrency Stress Test Results", "32")
    ]
    for t_no, t_title, pg in tables_list:
        doc.draw_text(t_no, doc.margin_left, doc.cursor_y, font="F2", size=9.5)
        doc.draw_text(t_title, doc.margin_left + 80, doc.cursor_y, font="F1", size=9.5)
        doc.draw_right_text(pg, doc.cursor_y, font="F1", size=9.5)
        doc.cursor_y -= 18

    # =========================================================================
    # PRELIMINARY PAGE (viii): List of Figures & Symbols
    # =========================================================================
    doc.start_page("preliminary", 8)
    y = 740
    doc.draw_centered_text("LIST OF FIGURES", y, font="F2", size=14)
    doc.cursor_y = y - 30
    
    doc.draw_text("FIGURE NO.", doc.margin_left, doc.cursor_y, font="F2", size=10)
    doc.draw_text("TITLE", doc.margin_left + 85, doc.cursor_y, font="F2", size=10)
    doc.draw_right_text("PAGE NO.", doc.cursor_y, font="F2", size=10)
    doc.cursor_y -= 14
    doc.draw_line(doc.margin_left, doc.cursor_y, doc.width - doc.margin_right, doc.cursor_y, line_width=0.75)
    doc.cursor_y -= 14
    
    figures_list = [
        ("Figure 5.1", "Three-Tier Architectural Model of Shareholders Portal", "17"),
        ("Figure 5.2", "Use Case Diagram for Shareholder and Registrar Roles", "21"),
        ("Figure 5.3", "Class & Relational Entity Model", "22"),
        ("Figure 5.4", "Sequence Workflow of Real-Time Price Drop Alert", "23"),
        ("Figure A2.1", "Public Portal Landing Page and Authentication Screen", "41"),
        ("Figure A2.2", "Consolidated Bento Grid Shareholder Portfolio Dashboard", "42"),
        ("Figure A2.3", "Digital Share Certificate with Official RTA Seal", "42"),
        ("Figure A2.4", "Real-Time Mobile Price Drop Slide-Down Banner & SMS Mockup", "43"),
        ("Figure A2.5", "Proportional Weighted E-Voting Interface & Scrutineer Turnout", "44"),
        ("Figure A2.6", "Registrar Admin KYC Verification and Share Allotment Hub", "44")
    ]
    for f_no, f_title, pg in figures_list:
        doc.draw_text(f_no, doc.margin_left, doc.cursor_y, font="F2", size=9.5)
        doc.draw_text(f_title, doc.margin_left + 85, doc.cursor_y, font="F1", size=9.5)
        doc.draw_right_text(pg, doc.cursor_y, font="F1", size=9.5)
        doc.cursor_y -= 16

    # =========================================================================
    # PRELIMINARY PAGE (ix): Symbols and Abbreviations
    # =========================================================================
    doc.cursor_y -= 30
    doc.draw_centered_text("LIST OF SYMBOLS & ABBREVIATIONS", doc.cursor_y, font="F2", size=14)
    doc.cursor_y -= 25
    
    abbrevs = [
        ("RTA", "Registrar and Share Transfer Agent"),
        ("2FA", "Two-Factor / Two-Way Authentication"),
        ("OTP", "One-Time Password"),
        ("CIN", "Corporate Identification Number"),
        ("ISIN", "International Securities Identification Number"),
        ("AGM", "Annual General Meeting"),
        ("EGM", "Extraordinary General Meeting"),
        ("CMP", "Current Market Price"),
        ("KYC", "Know Your Customer"),
        ("PAN", "Permanent Account Number"),
        ("PDO", "PHP Data Objects"),
        ("RBAC", "Role-Based Access Control"),
        ("SMS", "Short Message Service"),
        ("AJAX", "Asynchronous JavaScript and XML"),
        ("REST", "Representational State Transfer"),
        ("API", "Application Programming Interface")
    ]
    for abbr, full in abbrevs:
        doc.draw_text(abbr, doc.margin_left + 15, doc.cursor_y, font="F2", size=9.5)
        doc.draw_text(full, doc.margin_left + 100, doc.cursor_y, font="F1", size=9.5)
        doc.cursor_y -= 15

    # =========================================================================
    # CHAPTER 1: INTRODUCTION
    # =========================================================================
    doc.add_chapter_header(1, "INTRODUCTION")
    
    doc.add_section_header("1.1", "ABOUT THE PROJECT")
    doc.add_paragraph(
        "In modern capital market economies, corporate securities represent a pivotal instrument for wealth creation and public capital formation. "
        "Historically, individual shareholders maintained physical share certificates and received printed dividends via postal mail. "
        "With the advent of computerization, electronic depositories transformed shareholding, yet retail investors holding shares across multiple "
        "independent corporations remain encumbered by fragmented administrative channels.",
        offset_first_line=True
    )
    doc.add_paragraph(
        "Each issuing corporation typically contracts with independent Registrar and Transfer Agents (RTAs) or manages dedicated investor relations "
        "portals. Consequently, an active investor must memorize disparate credentials, verify separate KYC registries, manually track price "
        "fluctuations across stock tickers, and juggle voting ballots across isolated electronic voting portals.",
        offset_first_line=True
    )
    doc.add_paragraph(
        "The 'Consolidated Shareholders Service Portal' is an enterprise-grade digital solution designed to eliminate this fragmentation. "
        "Engineered on an agile PHP 8.x and MySQL stack, the platform presents a unified gateway where retail shareholders seamlessly access "
        "their consolidated equity portfolios across multiple issuing companies under a single authenticated identity. The portal merges multi-entity "
        "holdings, automates instantaneous share price drop alerts to investors' mobile phones, executes proportional weighted e-voting on corporate "
        "resolutions, and provides end-to-end digital registry operations for company registrars.",
        offset_first_line=True
    )
    
    doc.add_section_header("1.2", "OBJECTIVES OF THE SYSTEM")
    doc.add_paragraph(
        "The primary engineering objectives accomplished by this project are delineated as follows:",
        offset_first_line=False, space_below=6
    )
    doc.add_bullet("Unified Cross-Company Portfolio", "Aggregate multi-company holdings into a synchronized Bento Grid dashboard displaying total valuation, invested capital, and net profit/loss.")
    doc.add_bullet("Proactive Mobile Drop Notification Engine", "Calculate exact individualized loss impacts upon any market price drop and dispatch instant browser pushes and phone SMS alerts without page refreshes.")
    doc.add_bullet("Democratized Weighted E-Voting", "Enforce corporate governance standards by weighting AGM votes strictly by certified share volume (1 share = 1 vote weight) with complete duplicate vote prevention.")
    doc.add_bullet("Registrar Authority Command Center", "Equip RTAs with tools for KYC document verification, share allotment, company registry maintenance, and resolution management.")
    doc.add_bullet("Two-Way Grievance Redressal", "Provide a structured, threaded service ticket desk enabling direct communication between investors and corporate secretarial desks.")
    
    doc.add_section_header("1.3", "SCOPE AND TARGET STAKEHOLDERS")
    doc.add_paragraph(
        "The project encompasses three primary user tiers: (1) Verified Equity Shareholders who hold stocks across one or more corporate issuers; "
        "(2) Prospective / Unverified Shareholders awaiting KYC verification; and (3) Company Registrar Administrators (RTAs) responsible for "
        "statutory compliance, corporate master records, and corporate elections. The system operates locally or in the cloud using standard Apache, "
        "PHP, and MySQL infrastructure.",
        offset_first_line=True
    )

    # =========================================================================
    # CHAPTER 2: SYSTEM REQUIREMENTS
    # =========================================================================
    doc.add_chapter_header(2, "SYSTEM REQUIREMENTS")
    
    doc.add_section_header("2.1", "HARDWARE REQUIREMENTS")
    doc.add_paragraph(
        "The Consolidated Shareholders Service Portal is architected for maximum runtime efficiency and minimal hardware overhead. "
        "Both server hosting and client browser execution operate efficiently on standard commodity hardware as specified below.",
        offset_first_line=True, space_below=8
    )
    
    hw_headers = ["Parameter", "Server (Host) Minimum", "Client (Investor Machine)"]
    hw_rows = [
        ["Processor", "Dual-Core x86_64 CPU @ 2.0 GHz", "Single / Dual Core CPU @ 1.5 GHz"],
        ["System Memory (RAM)", "4 GB DDR4 RAM", "2 GB RAM (4 GB recommended)"],
        ["Storage Space", "10 GB free disk space (SSD/HDD)", "500 MB browser cache"],
        ["Network Interface", "100/1000 Mbps Ethernet / Wi-Fi", "Standard Broadband / 4G / 5G Mobile Data"],
        ["Display Resolution", "1280 x 720 (Headless or GUI)", "1024 x 768 or Smartphone Responsive View"]
    ]
    doc.add_table("Table 2.1: Hardware Specification Matrix", hw_headers, hw_rows, [110, 165, 164])
    
    doc.add_section_header("2.2", "SOFTWARE REQUIREMENTS")
    doc.add_paragraph(
        "The platform relies on open standard web technologies ensuring complete portability across Windows, macOS, and Linux.",
        offset_first_line=True, space_below=8
    )
    
    sw_headers = ["Component", "Software Specification", "Role in System"]
    sw_rows = [
        ["Operating System", "macOS 12+, Windows 10/11, Ubuntu 20.04+", "Host operating environment"],
        ["Web Server", "Apache HTTP Server 2.4.x (via XAMPP)", "HTTP/HTTPS request routing & serving"],
        ["Server Language", "PHP 8.1+ with PDO & cURL modules", "Application business logic & API execution"],
        ["Database Server", "MySQL 8.0+ / MariaDB 10.4+", "Relational database with InnoDB engine"],
        ["Client Browser", "Google Chrome 110+, Safari, Firefox", "Bento Grid presentation & AJAX poller"]
    ]
    doc.add_table("Table 2.2: Software & Platform Stack", sw_headers, sw_rows, [110, 165, 164])
    
    doc.add_section_header("2.3", "TECHNOLOGIES USED")
    doc.add_bullet("PHP 8.x", "Powers server-side session management, prepared statement queries, and transactional business logic.")
    doc.add_bullet("MySQL / MariaDB", "Maintains relational integrity, foreign key cascades, and unique constraints for voting and folios.")
    doc.add_bullet("HTML5 & CSS3 Bento UI", "Offers a modern glassmorphism interface with high visual hierarchy and responsive layout.")
    doc.add_bullet("JavaScript (ES6+)", "Orchestrates background polling (4.5s intervals), live chart updates, and push notification animations.")
    doc.add_bullet("Chart.js", "Renders interactive HTML5 Canvas donut and bar visualizations of shareholder sector allocations.")
    doc.add_bullet("Twilio REST API", "Dispatches automated carrier SMS text alerts and One-Time Passwords directly to registered phones.")
    
    doc.add_section_header("2.4", "DATABASE SPECIFICATIONS")
    doc.add_paragraph(
        "Database Name: `shareholder_portal_db`. Character Encoding: `utf8mb4` with `utf8mb4_unicode_ci` collation. "
        "Storage Engine: `InnoDB` ensuring full ACID compliance and transaction rollback protection.",
        offset_first_line=True
    )

    # =========================================================================
    # CHAPTER 3: ABOUT THE SOFTWARE
    # =========================================================================
    doc.add_chapter_header(3, "ABOUT THE SOFTWARE")
    
    doc.add_section_header("3.1", "PHP (HYPERTEXT PREPROCESSOR) 8.X ARCHITECTURE")
    doc.add_paragraph(
        "PHP is a widely utilized, server-side scripting language ideally suited for web applications. The Consolidated Shareholders Portal "
        "harnesses PHP 8.x for its Just-In-Time (JIT) performance enhancements, typed properties, and native security constructs. "
        "The system strictly implements the PHP Data Objects (PDO) extension, enforcing parameterized database queries that completely "
        "neutralize Structured Query Language (SQL) injection vectors.",
        offset_first_line=True
    )
    doc.add_paragraph(
        "Session authentication is guarded by PHP's built-in session engine configured with HTTP-only cookies and strict role inspection. "
        "Password verification utilizes the `password_hash()` and `password_verify()` API based on the robust Blowfish / Bcrypt hashing algorithm.",
        offset_first_line=True
    )
    
    doc.add_section_header("3.2", "MYSQL RELATIONAL DATABASE MANAGEMENT SYSTEM")
    doc.add_paragraph(
        "MySQL is an open-source relational database management system renowned for high speed, reliability, and standards conformance. "
        "In this portal, MySQL provides transactional storage for user accounts, corporate masters, share allotments, voting resolutions, and grievances. "
        "Foreign key constraints guarantee that shareholder deletions cleanly cascade, while uniqueness constraints (`resolution_id`, `user_id`) "
        "guarantee that duplicate ballots cannot be recorded even under race conditions.",
        offset_first_line=True
    )
    
    doc.add_section_header("3.3", "APACHE WEB SERVER AND XAMPP ENVIRONMENT")
    doc.add_paragraph(
        "Apache HTTP Server handles concurrent client requests using multi-processing modules (MPM). XAMPP packages Apache, MariaDB/MySQL, "
        "and PHP into a synchronized stack. In macOS and Windows, XAMPP simplifies port binding (Port 80/443 for web, 3306 for MySQL) "
        "and eliminates complex third-party library installations.",
        offset_first_line=True
    )
    
    doc.add_section_header("3.4", "BENTO GRID UI, TAILWIND CSS AND CHART.JS")
    doc.add_paragraph(
        "The user experience is built on modern Bento Grid design patterns, popularized by leading technology firms. Bento grids utilize "
        "asymmetrical modular cards to present complex information clearly: live stock tickers, net profit cards, voting actions, and phone mockups "
        "coexist cohesively without visual fatigue. Chart.js powers interactive sector breakdown graphs directly on the HTML5 Canvas.",
        offset_first_line=True
    )
    
    doc.add_section_header("3.5", "TWILIO COMMUNICATION GATEWAY & REST API")
    doc.add_paragraph(
        "Twilio is a cloud communications platform that enables software applications to make and receive phone calls, send and receive text "
        "messages, and perform other communication functions using its web service APIs. In this project, Twilio REST API endpoints are invoked "
        "via PHP cURL to deliver automated SMS price drop alerts and 2FA OTP codes directly to investors' mobile devices.",
        offset_first_line=True
    )

    # =========================================================================
    # CHAPTER 4: PROBLEM DEFINITION AND PROPOSAL
    # =========================================================================
    doc.add_chapter_header(4, "PROBLEM DEFINITION AND PROPOSAL")
    
    doc.add_section_header("4.1", "INTRODUCTION")
    doc.add_paragraph(
        "Corporate shareholder management represents the legal bridge between capital allocators and issuing corporations. "
        "In conventional models, corporate secretarial teams and individual registrars maintain independent registries. "
        "This chapter identifies the systemic drawbacks of existing workflows and delineates the proposed solution.",
        offset_first_line=True
    )
    
    doc.add_section_header("4.2", "EXISTING SYSTEM AND LIMITATIONS")
    doc.add_paragraph(
        "Under the existing paradigm, shareholders face severe operational roadblocks:",
        offset_first_line=False, space_below=6
    )
    doc.add_bullet("Fragmented Master Profiles", "Investors holding shares in three corporations must create, manage, and memorize three disparate portal credentials with different RTA providers.")
    doc.add_bullet("No Proactive Mobile Crash Notifications", "When a company's market price drops, existing systems post no proactive alerts. Investors only notice their capital erosion days or weeks later upon manual login.")
    doc.add_bullet("Unweighted or Flawed E-Voting", "Many off-the-shelf survey or voting tools treat 1 user = 1 vote, violating statutory corporate laws which require voting power proportional to shares held.")
    doc.add_bullet("Paper-Heavy KYC and Physical Certificates", "Shareholder address changes, dividend queries, and certificate duplicates involve tedious physical paperwork and courier delays.")
    
    doc.add_section_header("4.3", "PROPOSED SYSTEM AND ADVANTAGES")
    doc.add_paragraph(
        "The proposed Consolidated Shareholders Service Portal resolves these limitations comprehensively:",
        offset_first_line=False, space_below=8
    )
    
    comp_headers = ["Feature Attribute", "Existing Legacy Systems", "Proposed Consolidated Portal"]
    comp_rows = [
        ["Portfolio View", "Disparate logins for each company", "Single unified Bento Grid dashboard"],
        ["Price Drop Alerts", "None; manual user inspection", "Instant slide-down browser push & phone SMS"],
        ["Loss Calculation", "Manual calculation by investor", "Automated individualized loss impact ($)"],
        ["Voting Weight", "Unweighted / manual ballot count", "Automated 1 Share = 1 Vote power engine"],
        ["Scrutineer Audit", "Manual verification spreadsheet", "Real-time turnout bars & CSV compliance logs"],
        ["Authentication", "Single factor password", "Two-Way Authentication (2FA) with mobile OTP"]
    ]
    doc.add_table("Table 4.1: Comparison between Existing and Proposed System", comp_headers, comp_rows, [110, 165, 164])
    
    doc.add_section_header("4.4", "ALGORITHMS AND METHODOLOGY")
    
    doc.add_subsection_header("4.4.1", "Real-Time Price Drop Impact Calculation Algorithm")
    doc.add_paragraph(
        "The price drop impact calculation algorithm monitors Current Market Price (CMP) modifications and calculates the individualized "
        "financial effect for every shareholder holding that security:",
        offset_first_line=False, space_below=6
    )
    doc.add_paragraph(
        "Mathematical Model:\n"
        "Let P_old be the previous market price and P_new be the updated market price of company C.\n"
        "Price Drop Condition: Delta_P = P_old - P_new > 0\n"
        "Percentage Drop: Drop_Pct = (Delta_P / P_old) * 100\n"
        "For each active shareholder i holding Q_i shares in company C:\n"
        "Individual Impact Loss: Impact_i = Q_i * Delta_P\n"
        "If Drop_Pct >= Threshold_i (default 0.00%):\n"
        "  - Insert notification record into `notifications` table\n"
        "  - Dispatch carrier SMS / WhatsApp alert to shareholder's registered phone\n"
        "  - Push event to active browser session via AJAX polling response.",
        offset_first_line=True, size=10, line_spacing=1.35
    )
    
    doc.cursor_y -= 8
    pdrop_headers = ["Shareholder", "Shares Held", "Old CMP ($)", "New CMP ($)", "Individual Loss Impact ($)"]
    pdrop_rows = [
        ["John Doe", "450 shares", "$185.00", "$150.00", "-$15,750.00 (Alert Triggered)"],
        ["Sarah Jenkins", "150 shares", "$185.00", "$150.00", "-$5,250.00 (Alert Triggered)"],
        ["Michael Chang", "0 shares", "$185.00", "$150.00", "$0.00 (No Alert Dispatched)"]
    ]
    doc.add_table("Table 4.2: Sample Price Drop Impact Computation Example", pdrop_headers, pdrop_rows, [95, 80, 80, 80, 104])
    
    doc.add_subsection_header("4.4.2", "Proportional Weighted E-Voting Algorithm")
    doc.add_paragraph(
        "Corporate governance mandates that ballot decisions reflect the true ownership stake of participating shareholders. "
        "The weighted voting algorithm guarantees this integrity:",
        offset_first_line=False, space_below=6
    )
    doc.add_paragraph(
        "Step 1: Shareholder S submits vote choice (FOR / AGAINST / ABSTAIN) on Resolution R of Company C.\n"
        "Step 2: Check current timestamp: start_date <= NOW() <= end_date. If false, reject vote.\n"
        "Step 3: Check table `votes`: if EXISTS (resolution_id = R.id AND user_id = S.id), reject duplicate ballot.\n"
        "Step 4: Query certified share quantity Q from `share_holdings` for user S in Company C.\n"
        "Step 5: If Q <= 0, reject with error 'No voting equity held'.\n"
        "Step 6: Insert into `votes`: (resolution_id = R.id, user_id = S.id, choice, shares_counted = Q, ip = Client_IP).\n"
        "Step 7: Scrutineer summary recalculation:\n"
        "        Total_For = SUM(shares_counted WHERE choice = 'FOR')\n"
        "        Total_Cast = SUM(shares_counted WHERE choice IN ('FOR', 'AGAINST'))\n"
        "        Approval_Pct = (Total_For / Total_Cast) * 100\n"
        "        If R.type == 'Special' and Approval_Pct >= 75%: Resolution Passed\n"
        "        Else if R.type == 'Ordinary' and Approval_Pct > 50%: Resolution Passed\n"
        "        Else: Resolution Defeated.",
        offset_first_line=True, size=10, line_spacing=1.35
    )
    
    doc.add_subsection_header("4.4.3", "Two-Way Authentication & Recovery Flow")
    doc.add_paragraph(
        "Protects user accounts through multi-factor validation. Upon entering credentials, a randomized 6-digit cryptographic OTP is generated, "
        "persisted in `password_reset_tokens` with a 15-minute expiration timestamp, and transmitted to the user's mobile device. "
        "Once verified, the session is promoted to authenticated state.",
        offset_first_line=True
    )
    
    doc.add_section_header("4.5", "FEASIBILITY STUDY")
    doc.add_bullet("Operational Feasibility", "The intuitive Bento Grid interface accommodates retail shareholders of varying technical proficiency. Registrar admins gain automated reports, eliminating tedious manual spreadsheet tracking.")
    doc.add_bullet("Technical Feasibility", "The system executes on ubiquitous PHP, MySQL, and Apache stacks with zero proprietary runtime licenses. The 4.5-second polling architecture works cleanly within standard browser networking limits.")
    doc.add_bullet("Economical Feasibility", "Open-source software tooling reduces upfront licensing costs to zero. Automated drop notifications prevent costly investment misjudgments, creating substantial value for stakeholders.")

    # =========================================================================
    # CHAPTER 5: SYSTEM DESIGN
    # =========================================================================
    doc.add_chapter_header(5, "SYSTEM DESIGN")
    
    doc.add_section_header("5.1", "INTRODUCTION")
    doc.add_paragraph(
        "System design bridges the requirements specification and software implementation. This chapter delineates the multi-tier architectural "
        "model, functional module divisions, Unified Modeling Language (UML) specifications, and normalized database schemas.",
        offset_first_line=True
    )
    
    doc.add_section_header("5.2", "SYSTEM ARCHITECTURE")
    doc.add_paragraph(
        "The system follows a classical 3-Tier Web Architecture:",
        offset_first_line=False, space_below=6
    )
    doc.add_bullet("Presentation Tier (Client)", "Rendered via HTML5, CSS3 Bento Grid styling, Tailwind utility classes, and Chart.js graphics. Manages user events, asynchronous polling timers, and slide-down push alerts.")
    doc.add_bullet("Application Tier (Server)", "PHP 8.x controllers and business modules. Enforces Role-Based Access Control (RBAC), manages session states, executes voting math, and handles Twilio API cURL requests.")
    doc.add_bullet("Data Tier (Database)", "MySQL relational database operating on the InnoDB engine. Stores relational tables, foreign key constraints, indexes, and transactional audit trails.")
    
    doc.add_section_header("5.3", "MODULE DESCRIPTION")
    doc.add_bullet("5.3.1 Authentication & Security Module", "Guards system access via Bcrypt encrypted credentials, 2FA OTP verification, and role-based redirects.")
    doc.add_bullet("5.3.2 Consolidated Portfolio Module", "Aggregates multi-company holdings, calculates total invested amount, current valuation, unrealized profit/loss, and renders printable digital share certificates.")
    doc.add_bullet("5.3.3 Real-Time Mobile Drop Engine", "Calculates loss impact when share prices drop and broadcasts slide-down banner and SMS alerts via 4.5s background polling.")
    doc.add_bullet("5.3.4 Proportional Weighted E-Voting", "Allows shareholders to cast ballots on AGM resolutions weighted 1:1 by share count, with live scrutineer turnout percentages.")
    doc.add_bullet("5.3.5 Registrar / RTA Command Center", "Enables admins to create companies, update market prices, verify KYC submissions, and allot shares.")
    doc.add_bullet("5.3.6 Grievance Redressal Desk", "Facilitates support ticket creation for dividends and transfers with threaded back-and-forth communication.")
    
    doc.add_section_header("5.4", "UML DIAGRAMS & WORKFLOWS")
    doc.add_paragraph(
        "The system's structural and behavioral characteristics are modeled using standard Unified Modeling Language constructs:",
        offset_first_line=True, space_below=6
    )
    doc.add_bullet("Use Case Diagram (Figure 5.2)", "Primary Actors: 'Shareholder' and 'Registrar Admin'. Shareholder use cases include: Login via 2FA, View Bento Portfolio, Download Digital Certificate, Cast Weighted Vote, Receive Price Drop Alert, Lodge Grievance. Admin use cases include: Verify KYC, Allot Shares, Update Stock Price, Create Resolution, Audit Voting Logs.")
    doc.add_bullet("Class Diagram (Figure 5.3)", "Entities: User (id, name, email, phone, role), Company (id, symbol, cin, isin, market_price), ShareHolding (id, user_id, company_id, quantity), Resolution (id, title, type, start_date), Vote (id, resolution_id, user_id, shares_counted), Grievance (id, ticket_no, status), Notification (id, impact_amount).")
    doc.add_bullet("Sequence Workflow (Figure 5.4)", "Registrar posts CMP drop -> DB records new price -> Notification daemon calculates impact for active holders -> Inserts records into notifications -> Shareholder browser poller fetches unread alert -> Slide-down UI banner triggers audio chime.")
    
    doc.add_section_header("5.5", "DATA DICTIONARY")
    doc.add_paragraph(
        "The data dictionary defines the structure, data types, constraints, and operational purposes of the database tables:",
        offset_first_line=True, space_below=6
    )
    
    u_headers = ["Field Name", "Data Type", "Constraint", "Description"]
    u_rows = [
        ["id", "INT", "PRIMARY KEY, AUTO_INCREMENT", "Unique internal user identifier"],
        ["name", "VARCHAR(120)", "NOT NULL", "Full legal name of shareholder or admin"],
        ["email", "VARCHAR(150)", "NOT NULL, UNIQUE", "Unique login email address"],
        ["password", "VARCHAR(255)", "NOT NULL", "Bcrypt hashed password string"],
        ["role", "ENUM('admin','shareholder')", "NOT NULL, DEFAULT 'shareholder'", "Role-based access level"],
        ["phone", "VARCHAR(30)", "NULL", "Mobile phone for 2FA OTP & drop SMS"],
        ["folio_number", "VARCHAR(50)", "UNIQUE, NULL", "Master depository folio number"],
        ["kyc_status", "ENUM('pending','verified','rejected')", "DEFAULT 'pending'", "Regulatory KYC verification status"]
    ]
    doc.add_table("Table 5.1: Data Dictionary - Users Table (`users`)", u_headers, u_rows, [85, 120, 115, 119])
    
    c_headers = ["Field Name", "Data Type", "Constraint", "Description"]
    c_rows = [
        ["id", "INT", "PRIMARY KEY, AUTO_INCREMENT", "Unique company identifier"],
        ["name", "VARCHAR(200)", "NOT NULL", "Registered corporate name"],
        ["symbol", "VARCHAR(30)", "NOT NULL, UNIQUE", "Stock ticker code (e.g., APEX, HREN)"],
        ["cin", "VARCHAR(50)", "NOT NULL, UNIQUE", "Corporate Identification Number"],
        ["isin", "VARCHAR(50)", "NOT NULL, UNIQUE", "International Securities ID Number"],
        ["face_value", "DECIMAL(10,2)", "DEFAULT 10.00", "Par value per equity share"],
        ["market_price", "DECIMAL(12,2)", "DEFAULT 100.00", "Current Market Price (CMP)"],
        ["total_shares", "BIGINT", "DEFAULT 1000000", "Total authorized & issued equity capital"]
    ]
    doc.add_table("Table 5.2: Data Dictionary - Companies Table (`companies`)", c_headers, c_rows, [85, 115, 120, 119])
    
    sh_headers = ["Field Name", "Data Type", "Constraint", "Description"]
    sh_rows = [
        ["id", "INT", "PRIMARY KEY, AUTO_INCREMENT", "Unique allotment record identifier"],
        ["user_id", "INT", "FOREIGN KEY -> users(id)", "Shareholder owner identifier"],
        ["company_id", "INT", "FOREIGN KEY -> companies(id)", "Issuing corporate entity identifier"],
        ["folio_number", "VARCHAR(50)", "NOT NULL", "Depository folio number"],
        ["quantity", "INT", "NOT NULL, DEFAULT 0", "Certified quantity of shares held"],
        ["avg_buy_price", "DECIMAL(12,2)", "DEFAULT 0.00", "Average acquisition cost per share"],
        ["certificate_no", "VARCHAR(60)", "NOT NULL", "Official certificate serial number"]
    ]
    doc.add_table("Table 5.3: Data Dictionary - Share Holdings Table (`share_holdings`)", sh_headers, sh_rows, [85, 115, 120, 119])
    
    v_headers = ["Field Name", "Data Type", "Constraint", "Description"]
    v_rows = [
        ["id", "INT", "PRIMARY KEY, AUTO_INCREMENT", "Unique ballot vote identifier"],
        ["resolution_id", "INT", "FOREIGN KEY -> resolutions(id)", "Corporate resolution being voted on"],
        ["user_id", "INT", "FOREIGN KEY -> users(id)", "Shareholder casting the ballot"],
        ["vote_choice", "ENUM('FOR','AGAINST','ABSTAIN')", "NOT NULL", "Shareholder ballot selection"],
        ["shares_counted", "INT", "NOT NULL, DEFAULT 1", "Proportional weight (exact shares owned)"],
        ["voted_at", "TIMESTAMP", "DEFAULT CURRENT_TIMESTAMP", "Audited vote submission timestamp"],
        ["ip_address", "VARCHAR(45)", "NULL", "Voter IP address for audit trail"]
    ]
    doc.add_table("Table 5.5: Data Dictionary - Votes Table (`votes`)", v_headers, v_rows, [85, 115, 120, 119])

    # =========================================================================
    # CHAPTER 6: IMPLEMENTATION
    # =========================================================================
    doc.add_chapter_header(6, "IMPLEMENTATION")
    
    doc.add_section_header("6.1", "INTRODUCTION")
    doc.add_paragraph(
        "Implementation translates structural blueprints into executable software routines. "
        "This chapter details key algorithmic routines, security controls, and background polling engines implemented in PHP 8.x.",
        offset_first_line=True
    )
    
    doc.add_section_header("6.2", "TWO-FACTOR SECURITY & SESSION MIDDLEWARE")
    doc.add_paragraph(
        "Every incoming HTTP request to protected endpoints is intercepted by `includes/auth.php`. "
        "The script verifies active PHP session tokens, validates role credentials (`admin` vs `shareholder`), and prevents unauthorized access.",
        offset_first_line=True, space_below=6
    )
    doc.add_paragraph(
        "Core Session Guard Code Pattern:\n"
        "  session_start();\n"
        "  if (!isset($_SESSION['user_id'])) {\n"
        "      header('Location: ../auth/login.php');\n"
        "      exit;\n"
        "  }\n"
        "  if ($required_role && $_SESSION['role'] !== $required_role) {\n"
        "      header('Location: ../auth/unauthorized.php');\n"
        "      exit;\n"
        "  }",
        offset_first_line=False, size=9.5, line_spacing=1.35
    )
    
    doc.add_section_header("6.3", "DYNAMIC SHARE PRICE DROP DETECTION & BROADCAST")
    doc.add_paragraph(
        "When an administrator updates a company's price in `admin/companies.php`, the transaction computes the downward difference. "
        "If a price decrease is detected, personalized loss alerts are immediately generated and stored in `notifications`.",
        offset_first_line=True, space_below=6
    )
    doc.add_paragraph(
        "Impact Broadcast Implementation Pattern:\n"
        "  $drop_per_share = $old_price - $new_price;\n"
        "  if ($drop_per_share > 0) {\n"
        "      $stmt = $pdo->prepare('SELECT user_id, quantity FROM share_holdings WHERE company_id = ?');\n"
        "      $stmt->execute([$company_id]);\n"
        "      while ($row = $stmt->fetch()) {\n"
        "          $loss_impact = $row['quantity'] * $drop_per_share;\n"
        "          $ins = $pdo->prepare('INSERT INTO notifications (user_id, company_id, impact_amount, status) VALUES (?, ?, ?, \"unread\")');\n"
        "          $ins->execute([$row['user_id'], $company_id, $loss_impact]);\n"
        "      }\n"
        "  }",
        offset_first_line=False, size=9.5, line_spacing=1.35
    )
    doc.add_paragraph(
        "Client Polling: In `assets/js/app.js`, a lightweight `setInterval()` calls `shareholder/check_notifications.php` every 4,500ms. "
        "Upon receiving unread alerts, it triggers the top slide-down banner and sends SMS notifications to the persistent smartphone mockup.",
        offset_first_line=True
    )
    
    doc.add_section_header("6.4", "WEIGHTED E-VOTING & SCRUTINEER AGGREGATION LOGIC")
    doc.add_paragraph(
        "In `shareholder/vote.php`, when an investor submits their ballot, the script verifies active dates and queries certified shares. "
        "A database uniqueness constraint on `(resolution_id, user_id)` guarantees duplicate votes cannot be committed even under concurrent requests.",
        offset_first_line=True
    )

    # =========================================================================
    # CHAPTER 7: TESTING
    # =========================================================================
    doc.add_chapter_header(7, "TESTING")
    
    doc.add_section_header("7.1", "INTRODUCTION")
    doc.add_paragraph(
        "Software testing verifies system reliability, correctness, and security. Testing ensures the platform meets functional requirements "
        "and handles edge cases such as zero-share voting attempts, price crash spikes, and concurrent session interactions.",
        offset_first_line=True
    )
    
    doc.add_section_header("7.2", "TESTING STRATEGIES")
    doc.add_bullet("Unit Testing", "Validates individual functional components such as password hash verification, mathematical impact calculations, and OTP generation routines.")
    doc.add_bullet("Functional Testing", "Evaluates full user workflows: 2FA login, portfolio viewing, certificate printing, grievance submission, and resolution voting.")
    doc.add_bullet("Integration Testing", "Validates interoperability between PHP backend modules, MySQL relational queries, AJAX polling loops, and the Twilio SMS gateway.")
    doc.add_bullet("Security & Stress Testing", "Assesses resistance against SQL injection, cross-site scripting (XSS), duplicate ballot submission race conditions, and session hijacking.")
    
    doc.add_section_header("7.3", "TEST PROCEDURES")
    doc.add_paragraph(
        "Testing was conducted systematically within the XAMPP runtime environment. Both administrative and shareholder sessions were tested "
        "in parallel across multiple browser windows to verify real-time price drop notifications and weighted voting updates.",
        offset_first_line=True, space_below=8
    )
    
    tc_headers = ["Test ID", "Scenario", "Input Condition", "Expected Result", "Status"]
    tc_rows = [
        ["TC-01", "2FA Shareholder Login", "Valid email, password, correct OTP", "Login successful; redirected to Bento portfolio", "PASS"],
        ["TC-02", "Invalid 2FA OTP Token", "Valid password, incorrect 6-digit OTP", "Access denied; 'Invalid OTP' prompt rendered", "PASS"],
        ["TC-03", "Password Reset via Phone OTP", "Registered mobile + valid OTP", "Allows password update; invalidates OTP token", "PASS"],
        ["TC-04", "Price Drop Impact Calculation", "CMP dropped -$25.00 for 450 shares", "Notification created with exact -$11,250 impact", "PASS"],
        ["TC-05", "Real-Time Push Notification", "Admin drops CMP in Window A", "Window B slides alert down within 4.5 seconds", "PASS"],
        ["TC-06", "Weighted Vote Proportionality", "Shareholder with 450 shares votes FOR", "Votes table logs `shares_counted = 450`", "PASS"],
        ["TC-07", "Duplicate Vote Prevention", "Same user votes twice on Resolution #1", "System throws unique error; second vote blocked", "PASS"],
        ["TC-08", "Non-Shareholder Voting Rights", "User with 0 shares attempts to vote", "Voting button disabled; message rendered", "PASS"],
        ["TC-09", "KYC Document Upload", "Uploads PAN proof PDF (<5MB)", "Stored in /uploads; status set to 'pending'", "PASS"],
        ["TC-10", "SQL Injection Resistance", "Injecting `' OR '1'='1` in email field", "Parameterized PDO safely neutralizes payload", "PASS"]
    ]
    doc.add_table("Table 7.1: Comprehensive System Test Cases and Validation Output", tc_headers, tc_rows, [55, 115, 120, 110, 39])
    
    doc.add_section_header("7.4", "PERFORMANCE & STRESS TESTING")
    doc.add_paragraph(
        "Load testing with ApacheBench (`ab -n 1000 -c 20`) demonstrated stable performance: sub-15ms response times on static assets "
        "and sub-45ms on complex database-backed portfolio views. Memory utilization remained below 8MB per PHP process.",
        offset_first_line=True
    )
    
    doc.add_section_header("7.5", "INTEGRATION TESTING")
    doc.add_paragraph(
        "Integration between the AJAX poller, PHP session management, and MySQL foreign key cascades was validated. "
        "When an administrator drops a stock price, the system executes the impact calculation query, updates the database, "
        "and notifies the shareholder's browser within the 4.5-second polling interval.",
        offset_first_line=True
    )

    # =========================================================================
    # CHAPTER 8: CONCLUSION AND FUTURE ENHANCEMENT
    # =========================================================================
    doc.add_chapter_header(8, "CONCLUSION AND FUTURE ENHANCEMENT")
    
    doc.add_section_header("8.1", "CONCLUSION")
    doc.add_paragraph(
        "The Consolidated Shareholders Service Portal successfully resolves the widespread fragmentation in modern equity shareholder management. "
        "By synthesizing cross-company holdings into a single authenticated master profile, retail investors gain clear visibility into their "
        "investments, portfolio valuations, and digital certificates.",
        offset_first_line=True
    )
    doc.add_paragraph(
        "The real-time price drop notification engine provides proactive mobile push and SMS alerts, protecting investors against sudden capital "
        "erosion. The proportional weighted e-voting engine ensures statutory compliance by accurately weighting ballots by share volume. "
        "The portal offers a complete, secure, and user-friendly digital ecosystem for all stakeholders.",
        offset_first_line=True
    )
    
    doc.add_section_header("8.2", "FUTURE ENHANCEMENTS")
    doc.add_paragraph(
        "Potential areas for future enhancement include:",
        offset_first_line=False, space_below=6
    )
    doc.add_bullet("Blockchain-Based Immutable Voting", "Implementing a permissioned Hyperledger Fabric blockchain ledger for voting ballots, creating an immutable cryptographic audit trail.")
    doc.add_bullet("Automated Dividend Direct Bank Transfer", "Integrating automated banking payment gateway APIs (e.g., NACH / UPI / ACH) for direct electronic dividend disbursements.")
    doc.add_bullet("Biometric Passkey Authentication (FIDO2)", "Supplementing SMS OTP with WebAuthn biometrics (TouchID, FaceID) to eliminate SIM-swapping risks.")
    doc.add_bullet("Native Mobile Apps", "Developing companion iOS and Android mobile apps using Flutter to provide native push notifications.")

    # =========================================================================
    # APPENDICES
    # =========================================================================
    doc.start_page("main", doc.get_next_main_page_num())
    y = 740
    doc.draw_centered_text("APPENDIX 1", y, font="F2", size=14)
    y -= 22
    doc.draw_centered_text("DATABASE SCHEMA & TABLE CREATION SCRIPTS", y, font="F2", size=12)
    doc.cursor_y = y - 30
    
    doc.add_paragraph(
        "The following SQL scripts define the database tables, data types, indexes, and foreign key relationships in `shareholder_portal_db`:",
        offset_first_line=False, space_below=8
    )
    
    sql_script = (
        "-- 1. Users Table (Registrars & Shareholders)\n"
        "CREATE TABLE `users` (\n"
        "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n"
        "  `name` VARCHAR(120) NOT NULL,\n"
        "  `email` VARCHAR(150) NOT NULL UNIQUE,\n"
        "  `password` VARCHAR(255) NOT NULL,\n"
        "  `role` ENUM('admin', 'shareholder') NOT NULL DEFAULT 'shareholder',\n"
        "  `phone` VARCHAR(30) NULL,\n"
        "  `folio_number` VARCHAR(50) NULL UNIQUE,\n"
        "  `kyc_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending'\n"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n"
        "-- 2. Companies Table (Corporate Issuers)\n"
        "CREATE TABLE `companies` (\n"
        "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n"
        "  `name` VARCHAR(200) NOT NULL,\n"
        "  `symbol` VARCHAR(30) NOT NULL UNIQUE,\n"
        "  `cin` VARCHAR(50) NOT NULL UNIQUE,\n"
        "  `isin` VARCHAR(50) NOT NULL UNIQUE,\n"
        "  `market_price` DECIMAL(12,2) NOT NULL DEFAULT 100.00\n"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n"
        "-- 3. Share Holdings Table\n"
        "CREATE TABLE `share_holdings` (\n"
        "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n"
        "  `user_id` INT NOT NULL,\n"
        "  `company_id` INT NOT NULL,\n"
        "  `folio_number` VARCHAR(50) NOT NULL,\n"
        "  `quantity` INT NOT NULL DEFAULT 0,\n"
        "  `certificate_no` VARCHAR(60) NOT NULL,\n"
        "  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,\n"
        "  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE\n"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\n\n"
        "-- 4. Weighted Votes Table\n"
        "CREATE TABLE `votes` (\n"
        "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n"
        "  `resolution_id` INT NOT NULL,\n"
        "  `user_id` INT NOT NULL,\n"
        "  `vote_choice` ENUM('FOR', 'AGAINST', 'ABSTAIN') NOT NULL,\n"
        "  `shares_counted` INT NOT NULL DEFAULT 1,\n"
        "  UNIQUE KEY `unique_vote` (`resolution_id`, `user_id`)\n"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
    )
    doc.add_paragraph(sql_script, offset_first_line=False, size=8.5, line_spacing=1.3)

    # APPENDIX 2: UI Screenshots Description
    doc.start_page("main", doc.get_next_main_page_num())
    y = 740
    doc.draw_centered_text("APPENDIX 2", y, font="F2", size=14)
    y -= 22
    doc.draw_centered_text("APPLICATION USER INTERFACE SCREENSHOTS", y, font="F2", size=12)
    doc.cursor_y = y - 30
    
    ui_descriptions = [
        ("Figure A2.1: Public Landing Page & Two-Way Login", "Features clean landing branding, live corporate sector metrics, and secure 2FA credential login with instant test account autofill buttons."),
        ("Figure A2.2: Consolidated Bento Grid Portfolio Dashboard", "Visualizes overall portfolio valuation, invested amounts, net profit/loss calculations, interactive Chart.js sector allocation donut graphs, and individual company equity rows."),
        ("Figure A2.3: Printable Digital Share Certificate", "Displays official corporate certificate format complete with ISIN, CIN, master folio serial, allotted shares, and verified RTA seal for legal compliance."),
        ("Figure A2.4: Real-Time Mobile Drop Alert Banner & Smartphone Mockup", "Demonstrates the animated slide-down push notification banner and persistent smartphone simulator receiving real-time SMS drop messages via 4.5s polling."),
        ("Figure A2.5: Proportional Weighted E-Voting Console", "Presents AGM/EGM agenda items, ordinary and special resolution voting buttons, and scrutineer turnout percentages reflecting votes weighted strictly 1:1 by shares owned."),
        ("Figure A2.6: Registrar Admin Command & KYC Allotment Center", "Provides comprehensive tools for managing corporate masters, updating stock prices, approving shareholder KYC documents, and allotting new share certificates.")
    ]
    for fig_no, fig_desc in ui_descriptions:
        doc.add_paragraph(fig_no, offset_first_line=False, size=10.5, line_spacing=1.4, space_below=2)
        doc.add_paragraph(fig_desc, offset_first_line=True, size=10, line_spacing=1.4, space_below=14)

    # =========================================================================
    # REFERENCES (Academic Style as per Specimen Page 3 & 12)
    # =========================================================================
    doc.start_page("main", doc.get_next_main_page_num())
    y = 740
    doc.draw_centered_text("REFERENCES", y, font="F2", size=14)
    doc.cursor_y = y - 45
    
    references = [
        ("1.", "Elmasri, R. and Navathe, S.B. (2017) 'Fundamentals of Database Systems', 7th edn, Pearson Education, Boston."),
        ("2.", "Freeman, E. and Robson, E. (2020) 'Head First JavaScript Programming', 2nd edn, O'Reilly Media, Sebastopol, CA."),
        ("3.", "Nixon, R. (2021) 'Learning PHP, MySQL & JavaScript: With jQuery, CSS & HTML5', 6th edn, O'Reilly Media, Sebastopol, CA."),
        ("4.", "Pressman, R.S. and Maxim, B.R. (2020) 'Software Engineering: A Practitioner's Approach', 9th edn, McGraw-Hill Education, New York."),
        ("5.", "Securities and Exchange Board of India (SEBI) (2015) 'Listing Obligations and Disclosure Requirements Regulations', Gazette of India."),
        ("6.", "Twilio Inc. (2024) 'Twilio REST API Reference Documentation for Programmable Messaging', Twilio Docs, San Francisco, CA."),
        ("7.", "Welling, L. and Thomson, L. (2016) 'PHP and MySQL Web Development', 5th edn, Addison-Wesley Professional, Boston.")
    ]
    
    for r_num, r_text in references:
        doc.ensure_space(36)
        doc.draw_text(r_num, doc.margin_left, doc.cursor_y, font="F2", size=10.5)
        lines = wrap(r_text, doc.usable_width - 25, 10.5)
        for i, l in enumerate(lines):
            doc.draw_text(l, doc.margin_left + 25, doc.cursor_y, font="F1", size=10.5)
            doc.cursor_y -= 15
        doc.cursor_y -= 6
        
    doc.finalize()

if __name__ == "__main__":
    out_file = sys.argv[1] if len(sys.argv) > 1 else "MCA_Project_Report_Shareholders_Portal.pdf"
    generate_full_mca_report(out_file)
