#!/usr/bin/env python3
"""
SIPPSES Application Local Server
Runs the Sistem Informasi Peneringkatan dan Penetapan Siswa Eligible SNBP locally.

Uses Python's built-in HTTP server to serve the application.
Requires SQLite database to be initialized.
"""

import http.server
import socketserver
import sqlite3
import os
import webbrowser
import json
import threading
import time
import mimetypes
from http import HTTPStatus

# Configuration
PORT = int(os.environ.get('PORT', '8000'))
DB_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'database', 'sippse.db')
HTML_DIR = os.path.dirname(os.path.abspath(__file__))

# Ensure database exists
def init_db():
    os.makedirs(os.path.dirname(DB_PATH), exist_ok=True)
    if not os.path.exists(DB_PATH):
        conn = sqlite3.connect(DB_PATH)
        c = conn.cursor()
        c.execute('''CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE,
            password VARCHAR(255),
            role TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )''')
        c.execute('''CREATE TABLE criteria (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_kriteria VARCHAR(50),
            bobot DECIMAL(4,2),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )''')
        c.execute('''CREATE TABLE students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nisn VARCHAR(20) UNIQUE,
            nama VARCHAR(100),
            nilai_ujian DECIMAL(5,2),
            nilai_raport DECIMAL(5,2),
            total_skor DECIMAL(5,2),
            status_eligible INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )''')
        c.execute('''CREATE TABLE calculation_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER,
            input_data JSON,
            hasil_skor DECIMAL(5,2),
            hasil_status INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id)
        )''')
        # Default admin
        c.execute("INSERT INTO users (username, password, role) VALUES (?, ?, ?)", 
                  ('admin', 'admin123', 'admin'))
        # Default criteria
        c.execute("INSERT INTO criteria (nama_kriteria, bobot) VALUES (?, ?)", ('Nilai Ujian', 0.60))
        c.execute("INSERT INTO criteria (nama_kriteria, bobot) VALUES (?, ?)", ('Nilai Raport', 0.40))
        conn.commit()
        conn.close()
        print(f"Database initialized at {DB_PATH}")


def seed_defaults():
    """Pastikan data awal (admin & kriteria) selalu tersedia."""
    conn = sqlite3.connect(DB_PATH)
    c = conn.cursor()
    if c.execute("SELECT COUNT(*) FROM users").fetchone()[0] == 0:
        c.execute("INSERT INTO users (username, password, role) VALUES (?, ?, ?)",
                  ('admin', 'admin123', 'admin'))
    if c.execute("SELECT COUNT(*) FROM criteria").fetchone()[0] == 0:
        c.execute("INSERT INTO criteria (nama_kriteria, bobot) VALUES (?, ?)", ('Nilai Ujian', 0.60))
        c.execute("INSERT INTO criteria (nama_kriteria, bobot) VALUES (?, ?)", ('Nilai Raport', 0.40))
    conn.commit()
    conn.close()

# Python calculation engine
def calculate_eligibility(nilai_ujian, nilai_raport, bobot_ujian=0.6, bobot_raport=0.4):
    total = (nilai_ujian * bobot_ujian) + (nilai_raport * bobot_raport)
    eligible = total >= 70
    return round(total, 2), eligible

# API handlers
class SIPPSESHandler(http.server.BaseHTTPRequestHandler):
    db_path = DB_PATH
    
    def log_message(self, format, *args):
        # Suppress default logging for cleaner output
        pass
    
    def send_cors(self):
        self.send_header('Access-Control-Allow-Origin', '*')
        self.send_header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
    
    def do_OPTIONS(self):
        self.send_response(200)
        self.send_cors()
        self.end_headers()
    
    def do_GET(self):
        parsed_path = self.path
        
        # API routes
        if parsed_path.startswith('/api/'):
            self.handle_api(parsed_path)
            return
        
        # Web routes
        self.handle_web(parsed_path)
    
    def do_POST(self):
        parsed_path = self.path
        
        # API routes
        if parsed_path.startswith('/api/'):
            self.handle_api(parsed_path)
            return
        
        # Web routes - POST for forms
        self.handle_web(parsed_path)
    
    def handle_api(self, path):
        from urllib.parse import urlparse, parse_qs
        parsed = urlparse(path)
        path_parts = parsed.path.split('/')
        
        # Extract endpoint and id
        endpoint = path_parts[2] if len(path_parts) > 2 else ''
        id_val = path_parts[3] if len(path_parts) > 3 else None
        
        # Use self.command for proper HTTP method detection (GET, POST, etc.)
        method = self.command
        params = parse_qs(parsed.query)
        
        try:
            if endpoint == 'auth' and method == 'GET':
                self.handle_auth_status()
                
            elif endpoint == 'auth' and method == 'POST':
                if id_val == 'logout':
                    self.handle_auth_logout()
                else:
                    content_length = int(self.headers.get('Content-Length', 0))
                    body = self.rfile.read(content_length).decode('utf-8')
                    data = json.loads(body) if body else {}
                    self.handle_auth_login(data)
                
            elif endpoint == 'students' and method == 'GET':
                if id_val:
                    self.handle_student_detail(id_val)
                    return
                page = int(params.get('page', [1])[0]) if params.get('page') else 1
                limit = int(params.get('limit', [20])[0]) if params.get('limit') else 20
                search = params.get('search', [''])[0] if params.get('search') else ''
                filter_val = params.get('filter', ['all'])[0] if params.get('filter') else 'all'
                self.handle_students_list(page, limit, search, filter_val)
                
            elif endpoint == 'students' and method == 'POST':
                content_length = int(self.headers.get('Content-Length', 0))
                body = self.rfile.read(content_length).decode('utf-8')
                data = json.loads(body)
                self.handle_students_create(data)
                
            elif endpoint == 'criteria' and method == 'GET':
                self.handle_criteria_list()
                
            elif endpoint == 'criteria' and method == 'POST':
                content_length = int(self.headers.get('Content-Length', 0))
                body = self.rfile.read(content_length).decode('utf-8')
                data = json.loads(body)
                self.handle_criteria_update(data)
                
            elif endpoint == 'calculate' and method == 'POST':
                content_length = int(self.headers.get('Content-Length', 0))
                body = self.rfile.read(content_length).decode('utf-8')
                data = json.loads(body)
                self.handle_calculate(data)
                
            else:
                self.send_error(404, message="Endpoint not found")
                
        except Exception as e:
            self.send_error(500, message=str(e))
    
    def handle_web(self, path):
        # Remove /sippses prefix if present
        clean_path = path.replace('/sippses', '').rstrip('/')
        
        # Security: don't serve files outside the directory
        if '..' in path or path.startswith('..'):
            self.send_error(403, message="Access denied")
            return
        
        # Static assets (CSS/JS/images)
        if clean_path.startswith('/static/') or clean_path.startswith('/assets/'):
            asset_path = os.path.join(HTML_DIR, clean_path.lstrip('/'))
            if os.path.isfile(asset_path):
                ctype = mimetypes.guess_type(asset_path)[0] or 'application/octet-stream'
                with open(asset_path, 'rb') as f:
                    content = f.read()
                self.send_response(200)
                self.send_header('Content-Type', ctype)
                self.end_headers()
                self.wfile.write(content)
            else:
                self.send_error(404, message="Asset not found")
            return
        
        if clean_path in ('', '/favicon.ico'):
            self.send_response(204 if clean_path == '/favicon.ico' else 200)
            self.end_headers()
            return
        
        # Route to appropriate HTML file
        html_file = os.path.join(HTML_DIR, 'index.php')
        
        if clean_path == '/' or clean_path == '/login':
            html_file = os.path.join(HTML_DIR, 'views', 'login.php')
        elif clean_path == '/dashboard':
            html_file = os.path.join(HTML_DIR, 'views', 'dashboard.php')
        elif clean_path == '/input':
            html_file = os.path.join(HTML_DIR, 'views', 'students', 'create.php')
        elif clean_path == '/ranking':
            html_file = os.path.join(HTML_DIR, 'views', 'ranking.php')
        elif clean_path.startswith('/students/'):
            sid = clean_path.replace('/students/', '')
            html_file = os.path.join(HTML_DIR, 'views', 'students', 'create.php')
            # Could add student ID handling here
        else:
            html_file = os.path.join(HTML_DIR, 'index.php')
        
        try:
            with open(html_file, 'r', encoding='utf-8') as f:
                content = f.read()
            self.send_response(200)
            self.send_cors()
            self.send_header('Content-Type', 'text/html; charset=utf-8')
            self.end_headers()
            self.wfile.write(content.encode('utf-8'))
        except FileNotFoundError:
            self.send_error(404, message="File not found")
    
    # API handler implementations
    def handle_auth_status(self):
        # Check session via cookie or query
        # For simplicity, check if we have a logged in state
        cookie = self.headers.get('Cookie', '')
        has_session = 'user_id=' in cookie
        
        # Read from SQLite to check if user exists
        try:
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            users = c.execute("SELECT id, username, role FROM users LIMIT 1").fetchall()
            conn.close()
            
            response = {
                'authenticated': has_session or len(users) > 0,
                'username': users[0][1] if users else '',
                'role': users[0][2] if users else ''
            }
        except:
            response = {'authenticated': False, 'username': '', 'role': ''}
        
        self.send_response(200)
        self.send_cors()
        self.send_header('Content-Type', 'application/json')
        self.end_headers()
        self.wfile.write(json.dumps(response).encode('utf-8'))
    
    def handle_auth_login(self, data):
        username = data.get('username', '')
        password = data.get('password', '')
        
        try:
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            user = c.execute("SELECT id, username, password, role FROM users WHERE username = ?", (username,)).fetchone()
            conn.close()
            
            # Demo auth: username valid + password tidak kosong
            if user and password:
                self.send_response(200)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.send_header('Set-Cookie', f'user_id={user[0]}; Path=/; HttpOnly')
                self.end_headers()
                self.wfile.write(json.dumps({
                    'success': True,
                    'username': user[1],
                    'role': user[3]
                }).encode('utf-8'))
            else:
                self.send_response(200)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': False, 'message': 'Username atau password salah'}).encode('utf-8'))
        except Exception as e:
            self.send_error(500, message=str(e))
    
    def get_weights(self):
        """Ambil bobot kriteria aktif dari database (fallback 0.6/0.4)."""
        try:
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            rows = c.execute("SELECT bobot FROM criteria ORDER BY id").fetchall()
            conn.close()
            if len(rows) >= 2:
                return float(rows[0][0]), float(rows[1][0])
        except Exception:
            pass
        return 0.6, 0.4

    def handle_auth_logout(self):
        self.send_response(200)
        self.send_cors()
        self.send_header('Content-Type', 'application/json')
        self.send_header('Set-Cookie', 'user_id=; Path=/; Max-Age=0; HttpOnly')
        self.end_headers()
        self.wfile.write(json.dumps({'success': True}).encode('utf-8'))

    def handle_students_list(self, page, limit, search, filter_val):
        try:
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            
            offset = (page - 1) * limit
            query = "SELECT * FROM students WHERE 1"
            count_query = "SELECT COUNT(*) FROM students WHERE 1"
            params = []
            
            if search:
                query += " AND (nisn LIKE ? OR nama LIKE ?)"
                count_query += " AND (nisn LIKE ? OR nama LIKE ?)"
                search_param = f"%{search}%"
                params.extend([search_param, search_param])
            
            if filter_val == 'eligible':
                query += " AND status_eligible = 1"
                count_query += " AND status_eligible = 1"
            elif filter_val == 'not_eligible':
                query += " AND status_eligible = 0"
                count_query += " AND status_eligible = 0"
            
            query += " ORDER BY total_skor DESC LIMIT ? OFFSET ?"
            params.extend([limit, offset])
            
            students = c.execute(query, params).fetchall()
            total = c.execute(count_query).fetchone()[0]
            
            # Format results
            result_students = []
            for s in students:
                result_students.append({
                    'id': s[0], 'nisn': s[1], 'nama': s[2],
                    'nilai_ujian': s[3], 'nilai_raport': s[4],
                    'total_skor': s[5], 'status_eligible': s[6],
                    'created_at': s[7]
                })
            
            response = {
                'students': result_students,
                'total': total,
                'page': page,
                'last_page': (total + limit - 1) // limit if limit > 0 else 1,
                'per_page': limit
            }
            
            conn.close()
            
            self.send_response(200)
            self.send_cors()
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps(response).encode('utf-8'))
            
        except Exception as e:
            self.send_error(500, message=str(e))
    
    def handle_student_detail(self, student_id):
        try:
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            s = c.execute("SELECT * FROM students WHERE id = ?", (student_id,)).fetchone()
            conn.close()

            if s:
                student = {
                    'id': s[0], 'nisn': s[1], 'nama': s[2],
                    'nilai_ujian': s[3], 'nilai_raport': s[4],
                    'total_skor': s[5], 'status_eligible': s[6],
                    'created_at': s[7]
                }
                response = {'success': True, 'student': student}
                status = 200
            else:
                response = {'success': False, 'message': 'Siswa tidak ditemukan'}
                status = 404

            self.send_response(status)
            self.send_cors()
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps(response).encode('utf-8'))
        except Exception as e:
            self.send_error(500, message=str(e))

    def handle_students_create(self, data):
        try:
            nisn = data.get('nisn', '')
            nama = data.get('nama', '')
            nilai_ujian = float(data.get('nilai_ujian', 0))
            nilai_raport = float(data.get('nilai_raport', 0))
            
            # Validate
            if not nisn or not nama:
                self.send_response(400)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': False, 'message': 'NISN and nama required'}).encode('utf-8'))
                return
            
            # Check duplicate NISN
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            existing = c.execute("SELECT id FROM students WHERE nisn = ?", (nisn,)).fetchone()
            
            if existing:
                self.send_response(400)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': False, 'message': 'NISN already registered'}).encode('utf-8'))
                conn.close()
                return
            
            # Calculate eligibility memakai bobot aktif dari database
            bobot_ujian, bobot_raport = self.get_weights()
            total_skor, status_eligible = calculate_eligibility(nilai_ujian, nilai_raport, bobot_ujian, bobot_raport)
            
            # Save to database
            c.execute("INSERT INTO students (nisn, nama, nilai_ujian, nilai_raport, total_skor, status_eligible) VALUES (?, ?, ?, ?, ?, ?)",
                      (nisn, nama, nilai_ujian, nilai_raport, total_skor, 1 if status_eligible else 0))
            student_id = c.lastrowid
            
            # Save calculation log
            input_data = json.dumps({'nisn': nisn, 'nama': nama, 'nilai_ujian': nilai_ujian, 'nilai_raport': nilai_raport, 'bobot_ujian': bobot_ujian, 'bobot_raport': bobot_raport})
            c.execute("INSERT INTO calculation_logs (student_id, input_data, hasil_skor, hasil_status) VALUES (?, ?, ?, ?)",
                      (student_id, input_data, total_skor, 1 if status_eligible else 0))
            
            conn.commit()
            
            # Get the new student
            student = c.execute("SELECT * FROM students WHERE id = ?", (student_id,)).fetchone()
            
            response = {
                'success': True,
                'message': 'Data siswa berhasil disimpan',
                'student': {
                    'id': student[0], 'nisn': student[1], 'nama': student[2],
                    'nilai_ujian': student[3], 'nilai_raport': student[4],
                    'total_skor': student[5], 'status_eligible': bool(student[6]),
                    'created_at': student[7]
                }
            }
            
            conn.close()
            
            self.send_response(201)
            self.send_cors()
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps(response).encode('utf-8'))
            
        except Exception as e:
            self.send_error(500, message=str(e))
    
    def handle_criteria_list(self):
        try:
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            criteria = c.execute("SELECT * FROM criteria ORDER BY id").fetchall()
            conn.close()
            
            response = {'success': True, 'criteria': [
                {'id': r[0], 'nama_kriteria': r[1], 'bobot': r[2]} for r in criteria
            ]}
            
            self.send_response(200)
            self.send_cors()
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps(response).encode('utf-8'))
            
        except Exception as e:
            self.send_error(500, message=str(e))
    
    def handle_criteria_update(self, data):
        try:
            # Batch update: {"items": [{"id": 1, "bobot": 0.7}, ...]}
            if 'items' in data:
                items = data.get('items', [])
                if not items or any(not it.get('id') or it.get('bobot') is None for it in items):
                    self.send_response(400)
                    self.send_cors()
                    self.send_header('Content-Type', 'application/json')
                    self.end_headers()
                    self.wfile.write(json.dumps({'success': False, 'message': 'Data kriteria tidak lengkap'}).encode('utf-8'))
                    return
                total = sum(float(it['bobot']) for it in items)
                if abs(total - 1.0) > 0.001:
                    self.send_response(400)
                    self.send_cors()
                    self.send_header('Content-Type', 'application/json')
                    self.end_headers()
                    self.wfile.write(json.dumps({'success': False, 'message': f'Total bobot harus 1.00, saat ini: {round(total, 2)}'}).encode('utf-8'))
                    return
                conn = sqlite3.connect(self.db_path)
                c = conn.cursor()
                for it in items:
                    c.execute("UPDATE criteria SET bobot = ? WHERE id = ?", (float(it['bobot']), int(it['id'])))
                conn.commit()
                conn.close()
                self.send_response(200)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': True, 'message': 'Bobot kriteria berhasil diperbarui'}).encode('utf-8'))
                return

            criteria_id = data.get('id', 0)
            bobot = float(data.get('bobot', 0))
            
            if not criteria_id or bobot < 0 or bobot > 1:
                self.send_response(400)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': False, 'message': 'Invalid criteria ID or bobot'}).encode('utf-8'))
                return
            
            # Check total bobot
            conn = sqlite3.connect(self.db_path)
            c = conn.cursor()
            
            # Get current total
            all_criteria = c.execute("SELECT id, bobot FROM criteria").fetchall()
            current_total = sum(r[1] for r in all_criteria)
            
            # Get current bobot of this criteria
            current_bobot = None
            for r in all_criteria:
                if r[0] == criteria_id:
                    current_bobot = r[1]
                    break
            
            if current_bobot is None:
                self.send_response(404)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': False, 'message': 'Criteria not found'}).encode('utf-8'))
                conn.close()
                return
            
            new_total = current_total - current_bobot + bobot
            
            if abs(new_total - 1.0) > 0.001:
                self.send_response(400)
                self.send_cors()
                self.send_header('Content-Type', 'application/json')
                self.end_headers()
                self.wfile.write(json.dumps({'success': False, 'message': f'Total bobot must be 1.00, current: {new_total}'}).encode('utf-8'))
                conn.close()
                return
            
            # Update
            c.execute("UPDATE criteria SET bobot = ? WHERE id = ?", (bobot, criteria_id))
            conn.commit()
            conn.close()
            
            self.send_response(200)
            self.send_cors()
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps({'success': True, 'message': 'Bobot kriteria berhasil diperbarui'}).encode('utf-8'))
            
        except Exception as e:
            self.send_error(500, message=str(e))
    
    def handle_calculate(self, data):
        try:
            nilai_ujian = float(data.get('nilai_ujian', 0))
            nilai_raport = float(data.get('nilai_raport', 0))
            w_ujian, w_raport = self.get_weights()
            bobot_ujian = float(data.get('bobot_ujian', w_ujian))
            bobot_raport = float(data.get('bobot_raport', w_raport))
            
            total_skor, status_eligible = calculate_eligibility(nilai_ujian, nilai_raport, bobot_ujian, bobot_raport)
            
            response = {
                'success': True,
                'total_skor': total_skor,
                'status_eligible': status_eligible
            }
            
            self.send_response(200)
            self.send_cors()
            self.send_header('Content-Type', 'application/json')
            self.end_headers()
            self.wfile.write(json.dumps(response).encode('utf-8'))
            
        except Exception as e:
            self.send_error(500, message=str(e))

def main():
    print("=" * 60)
    print("SIPPSES - Sistem Informasi Peneringkatan dan Penetapan Siswa Eligible SNBP")
    print("=" * 60)
    print()
    
    # Initialize database
    init_db()
    seed_defaults()
    print("✓ Database initialized")
    print()
    
    # Change to application directory
    os.chdir(os.path.dirname(os.path.abspath(__file__)))
    
    # Start server
    handler = SIPPSESHandler
    socketserver.ThreadingTCPServer.allow_reuse_address = True
    
    try:
        with socketserver.ThreadingTCPServer(("0.0.0.0", PORT), handler) as httpd:
            httpd.daemon_threads = True
            print(f"🌐 Server running at http://localhost:{PORT}/")
            print(f"📱 Access the application from any device on your network")
            print()
            print("Available routes:")
            print(f"  http://localhost:{PORT}/login    - Login page")
            print(f"  http://localhost:{PORT}/dashboard - Dashboard (after login)")
            print(f"  http://localhost:{PORT}/input     - Input data siswa")
            print(f"  http://localhost:{PORT}/ranking   - Ranking & Hasil")
            print()
            print("Default login credentials:")
            print("  Username: admin")
            print("  Password: admin123")
            print()
            print("Press Ctrl+C to stop the server")
            print()
            
            httpd.serve_forever()
    except KeyboardInterrupt:
        print("\n🛑 Server stopped")
    except Exception as e:
        print(f"❌ Error starting server: {e}")

if __name__ == "__main__":
    main()