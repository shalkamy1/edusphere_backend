import zipfile
import xml.etree.ElementTree as ET
import json

def get_text(cell):
    text = []
    for node in cell.iter():
        if node.tag.endswith('}t') and node.text:
            text.append(node.text.strip())
    return ' '.join(text).strip()

filename = r'd:\ERU\lev4 sem1\Schedule_2024_2025_BT_NEW[1]-1 (2).docx'
try:
    with zipfile.ZipFile(filename) as docx:
        xml_content = docx.read('word/document.xml')
        tree = ET.fromstring(xml_content)
        tables = []
        # Find all table nodes
        for tbl in tree.iter('{http://schemas.openxmlformats.org/wordprocessingml/2006/main}tbl'):
            table_data = []
            for row in tbl.iter('{http://schemas.openxmlformats.org/wordprocessingml/2006/main}tr'):
                row_data = []
                for cell in row.iter('{http://schemas.openxmlformats.org/wordprocessingml/2006/main}tc'):
                    row_data.append(get_text(cell))
                table_data.append(row_data)
            tables.append(table_data)

    with open('tables.json', 'w', encoding='utf-8') as f:
        json.dump(tables, f, indent=2, ensure_ascii=False)
    print('Saved to tables.json')
except Exception as e:
    print(f"Error: {e}")
