import json
import re

TABLE_MAP = {
    'L1A': 1, 'L1B': 2, 'L1C': 3, 'L1D': 4, 'L1E': 5, 'L1F': 6,
    'L2A': 7, 'L2B': 8, 'L2C': 9,
    'L3MIS': 10, 'L3BA': 11, 'L3MKI': 12, 'L3DBF': 13,
    'L4MIS': 14, 'L4BA': 15, 'L4MKI': 16, 'L4DBF': 17
}

COURSE_ALIASES = {
    "IST103": "FUNDAMENTALS",
    "HM003": "ENGLISH",
    "HM001": "RUSSIAN",
    "HM006": "HUMAN",
    "HM009": "RESEARCH",
    "COS203": "OBJECT",
    "ECO203": "MONEY",
    "STA204": "STATISTICS",
    "IST205": "DATABASE",
    "IST206": "SYSTEM",
    "COS304": "STRUCTURE",
    "STA305": "STATISTICAL",
    "MGT306": "PRODUCTION",
    "COS305": "OPERATING",
    "MIS302": "COMMERCE",
    "MIS301": "DIGITAL",
    "BUA308": "ANALYSIS",
    "DAS305": "WAREHOUSE",
    "MKT401": "MARKETING",
    "ECO427": "FINANCE",
    "BIT406": "SECURITY",
    "MIS422": "GRADUATION",
    "MIS409": "PROJECT",
    "ECO305": "PUBLIC",
    "IST414": "MOBILE",
    "BUA422": "GRADUATION",
    "BUA305": "PRESCRIPTIVE",
    "ARI413": "MACHINE",
    "DAS409": "MINING",
    "MKI301": "INTELLIGENCE",
    "MKT404": "MARKETING",
    "MKI401": "GRADUATION",
    "MGT413": "RELATIONS",
    "ECO414": "ECONOMICS",
    "COS421": "COMPUTER",
    "MIS304": "DECISION",
    "DBE403": "DATABASE",
    "ECO415": "FEASIBILITY",
    "MGT101": "MANAGEMENT",
    "COS101": "SCIENCE",
    "ECO101": "MICROECONOMICS",
    "MTH103": "MATHEMATICS",
}

with open('tables.json', 'r', encoding='utf-8') as f:
    tables = json.load(f)

def extract_room(cell_text, section, original_course):
    cell_text = cell_text.upper()
    course_digits = re.findall(r'\d{3}', original_course)
    for cd in course_digits:
        cell_text = cell_text.replace(cd, "___", 1)

    matches = re.finditer(r'\b(?:G\d{2}|B\d{2}|\d{3}|S-A)\b', cell_text)
    rooms = []
    for m in matches:
        if m.group() != "___":
            rooms.append((m.group(), m.start()))
        
    if not rooms:
        return None
        
    if len(rooms) == 1:
        return rooms[0][0]
        
    if '_G1' in section:
        g1_idx = cell_text.find('G1')
        if g1_idx != -1:
            for r, ridx in rooms:
                if ridx > g1_idx:
                    return r
        return rooms[0][0]
    elif '_G2' in section:
        g2_idx = cell_text.find('G2')
        if g2_idx != -1:
            for r, ridx in rooms:
                if ridx > g2_idx:
                    return r
        return rooms[-1][0]
        
    # fallback to the last match
    return rooms[-1][0]

php_path = r"database\seeders\TeacherCourseSeeder.php"
with open(php_path, 'r', encoding='utf-8') as f:
    lines = f.readlines()

new_lines = []
matched_count = 0
not_found_count = 0

for line in lines:
    # Handle the updateOrCreate keys
    if "'section'      => $entry['section'] ?? null," in line:
        line = line.replace("'section'      => $entry['section']", "'room'         => $entry['room']")
        
    if "['teacher' =>" in line and "'section' =>" in line:
        course_match = re.search(r"'course'\s*=>\s*'([^']+)'", line)
        day_match = re.search(r"'day'\s*=>\s*'([^']+)'", line)
        section_match = re.search(r"'section'\s*=>\s*'([^']+)'", line)
        
        if course_match and day_match and section_match:
            original_course = course_match.group(1).upper()
            course_no_space = original_course.replace(" ", "")
            day = day_match.group(1).title()
            section = section_match.group(1)
            base_section = section.split('_')[0]
            
            alias = COURSE_ALIASES.get(course_no_space, "")
            
            table_idx = TABLE_MAP.get(base_section)
            found_room = None
            if table_idx is not None and table_idx < len(tables):
                table_data = tables[table_idx]
                current_day = None
                
                for row in table_data:
                    first_cell = row[0].strip().title()
                    if first_cell in ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"]:
                        current_day = first_cell
                        
                    if current_day == day:
                        for cell in row:
                            cell_clean = re.sub(r'\s+', '', cell).upper()
                            cell_clean = cell_clean.replace('-', '')
                            course_clean = course_no_space.replace('-', '')
                            
                            if (course_clean in cell_clean) or (alias and alias in cell.upper()):
                                found_room = extract_room(cell, section, original_course)
                                if found_room:
                                    break
                        if found_room:
                            break
            
            if found_room:
                line = re.sub(r"'section'\s*=>\s*'[^']+'", f"'room' => '{found_room}'", line)
                matched_count += 1
            else:
                line = re.sub(r"'section'\s*=>\s*'([^']+)'", r"'room' => '\1'", line)
                not_found_count += 1
                print(f"NOT FOUND: {original_course} on {day} ({section})")

    new_lines.append(line)

with open(php_path, 'w', encoding='utf-8') as f:
    f.writelines(new_lines)
print(f"Updated TeacherCourseSeeder.php: Matched {matched_count}, Not Found {not_found_count}")
