import os
import re

# Define paths
WORKSPACE_DIR = r"D:\Winara\ Project\pkl"
OUTPUT_FILE = os.path.join(WORKSPACE_DIR, "SourceCode_ePKL_HAKI.txt")

# Folders to scan
FOLDERS_TO_SCAN = [
    os.path.join(WORKSPACE_DIR, "epkl-api", "app"),
    os.path.join(WORKSPACE_DIR, "epkl-api", "routes"),
    os.path.join(WORKSPACE_DIR, "epkl-web", "src"),
    os.path.join(WORKSPACE_DIR, "epkl-app", "lib"),
]

# File extensions to include
INCLUDE_EXTENSIONS = {'.php', '.js', '.jsx', '.ts', '.tsx', '.dart', '.css', '.html'}

# Redaction patterns
# This matches variables containing password, secret, token, key, auth, credential, etc. (with or without prefixes like demoPassword, db_password)
REDACT_PATTERNS = [
    # Match assignment to password, secret, token, key, etc. with double quotes
    (r'(?i)(\b[a-zA-Z0-9_]*(?:password|passwd|pass|secret|token|credential|jwt|key|auth|pwd)[a-zA-Z0-9_]*\b\s*(?:=>|:=|=)\s*)("[^"]*")', r'\1"[REDACTED_FOR_SECURITY]"'),
    # Match assignment with single quotes
    (r'(?i)(\b[a-zA-Z0-9_]*(?:password|passwd|pass|secret|token|credential|jwt|key|auth|pwd)[a-zA-Z0-9_]*\b\s*(?:=>|:=|=)\s*)(\'[^\']*\')', r"\1'[REDACTED_FOR_SECURITY]'"),
    # Match URL/URI credentials
    (r'(?i)(mongodb\+srv://|mysql://|postgres://|redis://)([^:]+):([^@/]+)@', r'\1\2:[REDACTED_FOR_SECURITY]@'),
]

def redact_content(content):
    redacted = content
    for pattern, replacement in REDACT_PATTERNS:
        redacted = re.sub(pattern, replacement, redacted)
    return redacted

def main():
    print("Starting source code compilation for HAKI registration...")
    print(f"Workspace Directory: {WORKSPACE_DIR}")
    
    total_files = 0
    total_lines = 0
    
    with open(OUTPUT_FILE, 'w', encoding='utf-8') as out_file:
        # Write Title and Header info
        out_file.write("========================================================================\n")
        out_file.write("             LAMPIRAN KODE SUMBER PROGRAM KOMPUTER (SOURCE CODE)        \n")
        out_file.write("                    UNTUK DAFTAR HAK CIPTA (HAKI)                       \n")
        out_file.write("========================================================================\n\n")
        out_file.write("Nama Aplikasi : ePKL v3 - Smart Internship Monitoring System\n")
        out_file.write(f"Lokasi Projek : D:\\Winara Project\\pkl\n")
        out_file.write("Keterangan    : Seluruh file kode sumber telah dikonsolidasikan ke dalam\n")
        out_file.write("                satu file ini dengan menyembunyikan/menyensor data kredensial\n")
        out_file.write("                demi keamanan.\n\n")
        out_file.write("========================================================================\n")
        out_file.write("                          DAFTAR ISI FILE                               \n")
        out_file.write("========================================================================\n")
        
        # We will scan and collect file paths first to list them in the header index
        files_to_process = []
        for folder in FOLDERS_TO_SCAN:
            if not os.path.exists(folder):
                print(f"Warning: Folder not found, skipping: {folder}")
                continue
                
            for root, dirs, files in os.walk(folder):
                # Skip build, dist, or other cache directories if any exist inside
                if any(x in root for x in ['node_modules', 'vendor', 'build', 'dist', '.dart_tool']):
                    continue
                for file in files:
                    ext = os.path.splitext(file)[1].lower()
                    if ext in INCLUDE_EXTENSIONS:
                        full_path = os.path.join(root, file)
                        rel_path = os.path.relpath(full_path, WORKSPACE_DIR)
                        files_to_process.append((full_path, rel_path))
        
        # Sort files alphabetically for clean presentation
        files_to_process.sort(key=lambda x: x[1])
        
        for idx, (full_path, rel_path) in enumerate(files_to_process, 1):
            out_file.write(f"{idx:03d}. {rel_path}\n")
        
        out_file.write("\n========================================================================\n")
        out_file.write("                         KODE SUMBER PROGRAM                            \n")
        out_file.write("========================================================================\n\n")
        
        for idx, (full_path, rel_path) in enumerate(files_to_process, 1):
            print(f"Processing ({idx}/{len(files_to_process)}): {rel_path}")
            
            # Try reading file content
            content = ""
            for encoding in ['utf-8', 'latin-1', 'cp1252']:
                try:
                    with open(full_path, 'r', encoding=encoding) as f:
                        content = f.read()
                    break
                except UnicodeDecodeError:
                    continue
            
            if not content:
                print(f"Warning: Failed to read file {rel_path} with any common encoding.")
                continue
            
            # Redact secrets
            redacted_content_str = redact_content(content)
            line_count = len(redacted_content_str.splitlines())
            
            total_files += 1
            total_lines += line_count
            
            # Write file section in output
            out_file.write(f"/// START_OF_FILE: {rel_path} ({line_count} lines)\n")
            out_file.write(f"/// ====================================================================\n")
            out_file.write(redacted_content_str)
            if not redacted_content_str.endswith('\n'):
                out_file.write('\n')
            out_file.write(f"/// ====================================================================\n")
            out_file.write(f"/// END_OF_FILE: {rel_path}\n\n\n")
            
        out_file.write("========================================================================\n")
        out_file.write("                       AKHIR DARI DOKUMEN HAKI                          \n")
        out_file.write("========================================================================\n")
        
    print("\nCompilation completed successfully!")
    print(f"Total source files compiled: {total_files}")
    print(f"Total lines of code: {total_lines}")
    print(f"Output saved to: {OUTPUT_FILE}")

if __name__ == '__main__':
    main()
