<?php

// Server-only IT question bank. Keep IDs stable for unfinished quizzes.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

return [
    'easy' => [
        [
            'id' => 1,
            'question' => 'What does CPU stand for?',
            'options' => ['Computer Processing Unit', 'Central Processing Unit', 'Central Program Utility', 'Computer Program Unit'],
            'answer' => 1,
            'hint' => 'Think about the component that carries out program instructions.'
        ],
        [
            'id' => 2,
            'question' => 'Which language structures web pages?',
            'options' => ['CSS', 'SQL', 'HTML', 'PHP'],
            'answer' => 2,
            'hint' => 'Think about how headings, paragraphs and links are organised on a page.'
        ],
        [
            'id' => 3,
            'question' => 'Which device stores data permanently?',
            'options' => ['RAM', 'CPU', 'Cache', 'SSD'],
            'answer' => 3,
            'hint' => 'Consider whether the data survives when power is switched off.'
        ],
        [
            'id' => 4,
            'question' => 'What is the main purpose of CSS?',
            'options' => ['Style web pages', 'Store user records', 'Process SQL queries', 'Manage server sessions'],
            'answer' => 0,
            'hint' => 'Separate the appearance of a page from its content and server logic.'
        ],
        [
            'id' => 13,
            'question' => 'Which component holds working data temporarily while programs run?',
            'options' => ['RAM', 'SSD', 'DVD', 'Power supply'],
            'answer' => 0,
            'hint' => 'Working memory normally loses its contents without power.'
        ],
        [
            'id' => 14,
            'question' => 'Which device displays visual output?',
            'options' => ['Scanner', 'Monitor', 'Keyboard', 'Microphone'],
            'answer' => 1,
            'hint' => 'Look for an output device rather than an input device.'
        ],
        [
            'id' => 15,
            'question' => 'What is the main role of an operating system?',
            'options' => ['Replace all applications', 'Provide electrical power', 'Manage hardware and application resources', 'Design web logos'],
            'answer' => 2,
            'hint' => 'Applications need shared access to memory and devices.'
        ],
        [
            'id' => 16,
            'question' => 'Which application is used to visit websites?',
            'options' => ['Compiler', 'Disk formatter', 'File archiver', 'Web browser'],
            'answer' => 3,
            'hint' => 'It interprets content received from web servers.'
        ],
        [
            'id' => 17,
            'question' => 'What does a file extension usually indicate?',
            'options' => ['The file format or type', 'The owner\'s age', 'The monitor size', 'The CPU temperature'],
            'answer' => 0,
            'hint' => 'The letters after the final dot help applications recognise a file.'
        ],
        [
            'id' => 18,
            'question' => 'Which unit contains eight bits?',
            'options' => ['Hertz', 'Byte', 'Kilobit', 'Nibble'],
            'answer' => 1,
            'hint' => 'A bit stores a single binary digit.'
        ],
        [
            'id' => 19,
            'question' => 'Which number system uses only 0 and 1?',
            'options' => ['Hexadecimal', 'Octal', 'Binary', 'Decimal'],
            'answer' => 2,
            'hint' => 'Think about two possible electrical states.'
        ],
        [
            'id' => 20,
            'question' => 'What is the purpose of a backup?',
            'options' => ['Increase screen brightness', 'Remove the need for passwords', 'Replace the processor', 'Provide a recoverable copy of data'],
            'answer' => 3,
            'hint' => 'Consider how to recover after accidental deletion.'
        ],
        [
            'id' => 21,
            'question' => 'Which device forwards packets between different IP networks?',
            'options' => ['Router', 'Keyboard', 'Monitor', 'Printer'],
            'answer' => 0,
            'hint' => 'Traffic needs a path from one network to another.'
        ],
        [
            'id' => 22,
            'question' => 'What does Wi-Fi provide?',
            'options' => ['Document scanning', 'Wireless local network connectivity', 'Permanent file storage', 'CPU cooling'],
            'answer' => 1,
            'hint' => 'Devices exchange data without an Ethernet cable.'
        ],
        [
            'id' => 23,
            'question' => 'What is the purpose of DNS?',
            'options' => ['Supply electricity', 'Compile JavaScript', 'Translate domain names into records such as IP addresses', 'Compress photos'],
            'answer' => 2,
            'hint' => 'People use names while network connections use addresses.'
        ],
        [
            'id' => 24,
            'question' => 'What does HTTPS add to HTTP?',
            'options' => ['Unlimited bandwidth', 'Automatic backups', 'Offline access to every website', 'Transport encryption and server authentication'],
            'answer' => 3,
            'hint' => 'Think about protecting traffic between browser and server.'
        ],
        [
            'id' => 25,
            'question' => 'Which is a strong password practice?',
            'options' => ['Use a long unique password for each account', 'Reuse one short password', 'Publish passwords in a profile', 'Use only your first name'],
            'answer' => 0,
            'hint' => 'A breach of one account should not expose others.'
        ],
        [
            'id' => 26,
            'question' => 'What is phishing?',
            'options' => ['A CSS layout system', 'Deceptive messages that try to steal sensitive information', 'A method of cooling CPUs', 'A database backup format'],
            'answer' => 1,
            'hint' => 'An attacker may impersonate a trusted organisation.'
        ],
        [
            'id' => 27,
            'question' => 'What is malware?',
            'options' => ['A type of monitor', 'An HTML heading', 'Software designed to cause harm or abuse systems', 'Any software update'],
            'answer' => 2,
            'hint' => 'Consider software with a malicious purpose.'
        ],
        [
            'id' => 28,
            'question' => 'Which HTML element creates a hyperlink?',
            'options' => ['p', 'h1', 'ul', 'a'],
            'answer' => 3,
            'hint' => 'The element uses an href attribute for its destination.'
        ],
        [
            'id' => 29,
            'question' => 'Which HTML element represents an image?',
            'options' => ['img', 'table', 'form', 'section'],
            'answer' => 0,
            'hint' => 'Its src attribute identifies a visual resource.'
        ],
        [
            'id' => 30,
            'question' => 'Which CSS property sets text colour?',
            'options' => ['width', 'color', 'margin', 'display'],
            'answer' => 1,
            'hint' => 'Distinguish the foreground from the background.'
        ],
        [
            'id' => 31,
            'question' => 'Which language commonly adds browser interactivity?',
            'options' => ['Markdown', 'YAML', 'JavaScript', 'SQL'],
            'answer' => 2,
            'hint' => 'It can react to clicks and update the page.'
        ],
        [
            'id' => 32,
            'question' => 'Where is PHP code normally executed in a web application?',
            'options' => ['Inside the monitor', 'In a CSS selector', 'Only in a keyboard', 'On the server'],
            'answer' => 3,
            'hint' => 'The browser usually receives the resulting output.'
        ],
        [
            'id' => 33,
            'question' => 'What is a database table made of?',
            'options' => ['Rows and columns', 'Pixels and frames', 'Folders and shortcuts', 'Packets and routers'],
            'answer' => 0,
            'hint' => 'Think of records and their attributes.'
        ],
        [
            'id' => 34,
            'question' => 'Which SQL command adds a row?',
            'options' => ['GRANT', 'INSERT', 'SELECT', 'DROP'],
            'answer' => 1,
            'hint' => 'Adding data differs from reading existing data.'
        ],
        [
            'id' => 35,
            'question' => 'What is a variable in a program?',
            'options' => ['A fixed screen resolution', 'A database server brand', 'A named place or binding for a value', 'A physical network cable'],
            'answer' => 2,
            'hint' => 'Programs use names to work with changing data.'
        ],
        [
            'id' => 36,
            'question' => 'What is a loop used for?',
            'options' => ['Encrypting every file', 'Naming a website', 'Connecting a mouse', 'Repeating instructions'],
            'answer' => 3,
            'hint' => 'It avoids writing the same action many times.'
        ],
        [
            'id' => 37,
            'question' => 'What does a conditional statement do?',
            'options' => ['Choose actions based on a condition', 'Always stop the computer', 'Create a physical disk', 'Remove all variables'],
            'answer' => 0,
            'hint' => 'Think about choosing one path when a test is true.'
        ],
        [
            'id' => 38,
            'question' => 'What is a function?',
            'options' => ['A database password', 'A reusable block of code for a task', 'A type of monitor cable', 'A network address'],
            'answer' => 1,
            'hint' => 'Inputs and a return value can help organise repeated work.'
        ],
        [
            'id' => 39,
            'question' => 'What is an algorithm?',
            'options' => ['A web domain suffix', 'An image file extension', 'A sequence of steps to solve a problem', 'A specific laptop brand'],
            'answer' => 2,
            'hint' => 'A recipe is a useful analogy.'
        ],
        [
            'id' => 40,
            'question' => 'What is a software bug?',
            'options' => ['A scheduled backup', 'A hardware warranty', 'A network cable type', 'An error that causes unintended behaviour'],
            'answer' => 3,
            'hint' => 'Compare expected behaviour with actual behaviour.'
        ],
        [
            'id' => 41,
            'question' => 'What is debugging?',
            'options' => ['Finding and fixing faults in software', 'Choosing a wallpaper', 'Printing source code', 'Registering a domain'],
            'answer' => 0,
            'hint' => 'Logs and breakpoints help investigate failures.'
        ],
        [
            'id' => 42,
            'question' => 'What is source code?',
            'options' => ['A monitor\'s refresh rate', 'Program instructions written by developers', 'Only a program\'s logo', 'A computer\'s serial number'],
            'answer' => 1,
            'hint' => 'It is the human-readable material used to build software.'
        ],
        [
            'id' => 43,
            'question' => 'What does version control track?',
            'options' => ['Only internet speed', 'Printer ink levels', 'Changes to project files over time', 'Only CPU temperature'],
            'answer' => 2,
            'hint' => 'Earlier revisions can be reviewed or restored.'
        ],
        [
            'id' => 44,
            'question' => 'What is a Git repository?',
            'options' => ['A web browser cache only', 'A type of CPU', 'An email password', 'A project and its tracked version history'],
            'answer' => 3,
            'hint' => 'It stores revisions and references such as branches.'
        ],
        [
            'id' => 45,
            'question' => 'What is a software requirement?',
            'options' => ['A needed capability or constraint', 'A random colour choice', 'A processor instruction only', 'A deleted file'],
            'answer' => 0,
            'hint' => 'It states what a system must do or satisfy.'
        ],
        [
            'id' => 46,
            'question' => 'What is a user interface?',
            'options' => ['The CPU instruction set', 'The controls and presentation used to interact with software', 'Only the database engine', 'Only a power cable'],
            'answer' => 1,
            'hint' => 'Buttons and forms are common examples.'
        ],
        [
            'id' => 47,
            'question' => 'What is authentication?',
            'options' => ['Styling a button', 'Sorting a table', 'Verifying a claimed identity', 'Compressing a file'],
            'answer' => 2,
            'hint' => 'Logging in establishes who a user claims to be.'
        ],
        [
            'id' => 48,
            'question' => 'What is authorisation?',
            'options' => ['Checking monitor brightness', 'Converting HTML to CSS', 'Replacing a network cable', 'Deciding which actions an identity may perform'],
            'answer' => 3,
            'hint' => 'An identified user may still lack permission.'
        ],
        [
            'id' => 49,
            'question' => 'What is two-factor authentication?',
            'options' => ['Using two different categories of identity evidence', 'Entering the same password twice', 'Using two browser tabs', 'Sharing a password with a friend'],
            'answer' => 0,
            'hint' => 'Combine something known with something possessed or inherent.'
        ],
        [
            'id' => 50,
            'question' => 'What is an API?',
            'options' => ['A password manager brand', 'An interface through which software systems interact', 'A physical storage disk', 'A monitor setting'],
            'answer' => 1,
            'hint' => 'Applications use agreed operations and data formats.'
        ],
        [
            'id' => 51,
            'question' => 'What is JSON commonly used for?',
            'options' => ['Drawing only vector icons', 'Formatting a hard drive', 'Exchanging structured data', 'Cooling hardware'],
            'answer' => 2,
            'hint' => 'Objects and arrays represent data in text form.'
        ],
        [
            'id' => 52,
            'question' => 'What is an event in a user interface?',
            'options' => ['A database password', 'A file extension', 'A hardware warranty', 'An occurrence such as a click or key press'],
            'answer' => 3,
            'hint' => 'An application can register handlers for user actions.'
        ],
        [
            'id' => 53,
            'question' => 'In object-oriented programming, what is an object?',
            'options' => ['An instance with state and behaviour', 'Only a source code comment', 'A network cable', 'A SQL keyword'],
            'answer' => 0,
            'hint' => 'A class can describe how such instances are created.'
        ],
        [
            'id' => 54,
            'question' => 'What is a class in object-oriented programming?',
            'options' => ['A backup disk', 'A definition describing objects of a type', 'A single network packet', 'A browser tab'],
            'answer' => 1,
            'hint' => 'It commonly defines fields and methods.'
        ],
        [
            'id' => 55,
            'question' => 'Which storage device has no moving mechanical parts?',
            'options' => ['Tape drive', 'Optical disc drive', 'Solid-state drive', 'Magnetic hard disk'],
            'answer' => 2,
            'hint' => 'Flash memory does not need a rotating platter.'
        ],
        [
            'id' => 56,
            'question' => 'What is open-source software?',
            'options' => ['Software with no licence terms', 'Software that must run offline', 'Software that cannot be modified', 'Software whose licence permits source inspection and specified reuse'],
            'answer' => 3,
            'hint' => 'Source availability and licence permissions both matter.'
        ],
        [
            'id' => 57,
            'question' => 'What is the main purpose of antivirus software?',
            'options' => ['Detect and help block malicious software', 'Increase physical RAM', 'Replace all backups', 'Write HTML pages'],
            'answer' => 0,
            'hint' => 'It looks for threats in files and system activity.'
        ],
        [
            'id' => 58,
            'question' => 'What does downloading mean?',
            'options' => ['Restarting the operating system', 'Receiving data from a remote system', 'Sending a file to a remote system', 'Deleting a local folder'],
            'answer' => 1,
            'hint' => 'Consider the direction of transfer toward your device.'
        ],
    ],
    'medium' => [
        [
            'id' => 5,
            'question' => 'Which SQL command retrieves records?',
            'options' => ['INSERT', 'SELECT', 'UPDATE', 'DELETE'],
            'answer' => 1,
            'hint' => 'Think about reading existing rows without changing them.'
        ],
        [
            'id' => 6,
            'question' => 'What does a JavaScript event listener do?',
            'options' => ['Creates database tables', 'Encrypts stored passwords', 'Responds to selected events', 'Installs browser extensions'],
            'answer' => 2,
            'hint' => 'Consider what happens when a user clicks or types.'
        ],
        [
            'id' => 7,
            'question' => 'Which HTTP method is normally used to create a resource?',
            'options' => ['GET', 'HEAD', 'OPTIONS', 'POST'],
            'answer' => 3,
            'hint' => 'Consider whether the request changes server state or only reads it.'
        ],
        [
            'id' => 8,
            'question' => 'What is the purpose of a database primary key?',
            'options' => ['Identify each record uniquely', 'Encrypt every database column', 'Automatically back up records', 'Connect a database to the internet'],
            'answer' => 0,
            'hint' => 'Think about how two otherwise similar rows can be distinguished.'
        ],
        [
            'id' => 59,
            'question' => 'Which SQL clause filters rows before grouping?',
            'options' => ['WHERE', 'HAVING', 'ORDER BY', 'LIMIT'],
            'answer' => 0,
            'hint' => 'Apply row conditions before aggregate calculations.'
        ],
        [
            'id' => 60,
            'question' => 'Which SQL clause filters grouped results?',
            'options' => ['VALUES', 'HAVING', 'WHERE', 'JOIN'],
            'answer' => 1,
            'hint' => 'Aggregate conditions need to be evaluated after groups exist.'
        ],
        [
            'id' => 61,
            'question' => 'What does an INNER JOIN return?',
            'options' => ['Only unmatched rows', 'Every possible pair regardless of condition', 'Rows with matching join conditions in both tables', 'Every row from the left table regardless of matches'],
            'answer' => 2,
            'hint' => 'Both sides must satisfy the relationship.'
        ],
        [
            'id' => 62,
            'question' => 'What does a foreign key enforce?',
            'options' => ['Automatic encryption', 'Unique values in every column', 'Faster execution of every query', 'A reference to a valid key in another or the same table'],
            'answer' => 3,
            'hint' => 'It protects relationships between records.'
        ],
        [
            'id' => 63,
            'question' => 'Why use a database transaction for a bank transfer?',
            'options' => ['Both balance changes must succeed or fail together', 'It removes all locks permanently', 'It avoids checking balances', 'It makes all data public'],
            'answer' => 0,
            'hint' => 'Consider failure after only one account has changed.'
        ],
        [
            'id' => 64,
            'question' => 'What is a common trade-off of adding a database index?',
            'options' => ['It automatically encrypts records', 'Faster matching reads but extra storage and write work', 'All queries become slower with no benefit', 'It removes the need for constraints'],
            'answer' => 1,
            'hint' => 'The lookup structure must also be maintained.'
        ],
        [
            'id' => 65,
            'question' => 'Which JavaScript comparison checks equality without type coercion?',
            'options' => ['=', '!=', '===', '=='],
            'answer' => 2,
            'hint' => 'Value and type must agree.'
        ],
        [
            'id' => 66,
            'question' => 'What does JSON.parse do in JavaScript?',
            'options' => ['Convert any object into HTML', 'Send an HTTP request', 'Encrypt a string', 'Convert JSON text into a JavaScript value'],
            'answer' => 3,
            'hint' => 'Parsing interprets a textual representation.'
        ],
        [
            'id' => 67,
            'question' => 'What does await do inside an async JavaScript function?',
            'options' => ['Suspend that function until a promise settles', 'Block every browser task permanently', 'Turn every error into success', 'Start a new operating system'],
            'answer' => 0,
            'hint' => 'Other work can proceed while the asynchronous operation is pending.'
        ],
        [
            'id' => 68,
            'question' => 'Why call preventDefault in a form submit handler?',
            'options' => ['Cancel every network request', 'Stop the browser\'s default form submission', 'Remove all event listeners', 'Disable every input permanently'],
            'answer' => 1,
            'hint' => 'The handler may submit data using fetch instead.'
        ],
        [
            'id' => 69,
            'question' => 'What is event delegation?',
            'options' => ['Running events only on a server', 'Disabling event bubbling', 'Handling descendant events with a listener on an ancestor', 'Copying every listener into a database'],
            'answer' => 2,
            'hint' => 'Bubbling lets one parent handle many child controls.'
        ],
        [
            'id' => 70,
            'question' => 'Which CSS layout system is designed for rows and columns together?',
            'options' => ['Float only', 'Text decoration', 'Font family', 'Grid'],
            'answer' => 3,
            'hint' => 'Think of a two-dimensional layout.'
        ],
        [
            'id' => 71,
            'question' => 'What does the CSS selector .notice target?',
            'options' => ['Elements with class notice', 'Only the element with ID notice', 'All paragraph elements', 'Only a file called notice'],
            'answer' => 0,
            'hint' => 'A dot introduces a class selector.'
        ],
        [
            'id' => 72,
            'question' => 'Why use a label associated with a form input?',
            'options' => ['Hide the input from assistive tools', 'Improve accessibility and make the label activate the input', 'Encrypt the submitted value', 'Replace server validation'],
            'answer' => 1,
            'hint' => 'A control needs an accessible name.'
        ],
        [
            'id' => 73,
            'question' => 'Why validate form data on the server even after browser validation?',
            'options' => ['Servers cannot receive invalid data', 'CSS requires it', 'Clients can bypass or alter browser checks', 'Browser checks always run twice'],
            'answer' => 2,
            'hint' => 'Requests can be sent without using the form.'
        ],
        [
            'id' => 74,
            'question' => 'Which PHP function checks a password against a password_hash result?',
            'options' => ['md5', 'base64_decode', 'htmlspecialchars', 'password_verify'],
            'answer' => 3,
            'hint' => 'Use the matching password API rather than comparing plaintext.'
        ],
        [
            'id' => 75,
            'question' => 'What is the purpose of htmlspecialchars when rendering untrusted text in HTML?',
            'options' => ['Encode special HTML characters', 'Hash a password securely', 'Validate SQL syntax', 'Create a session ID'],
            'answer' => 0,
            'hint' => 'User text should be displayed rather than interpreted as markup.'
        ],
        [
            'id' => 76,
            'question' => 'Why store an authenticated user ID in a server-side session?',
            'options' => ['Disable all cookies', 'Associate later requests with the authenticated account', 'Allow the client to choose any identity', 'Publish the user\'s password'],
            'answer' => 1,
            'hint' => 'The session connects otherwise separate requests.'
        ],
        [
            'id' => 77,
            'question' => 'What does the HttpOnly cookie attribute restrict?',
            'options' => ['All network transmission', 'Cookie expiration', 'Access to the cookie through browser JavaScript', 'All server access to the cookie'],
            'answer' => 2,
            'hint' => 'It reduces script access to sensitive session cookies.'
        ],
        [
            'id' => 78,
            'question' => 'Which HTTP status indicates an unauthenticated request needs authentication?',
            'options' => ['200', '404', '500', '401'],
            'answer' => 3,
            'hint' => 'Distinguish missing credentials from a missing resource.'
        ],
        [
            'id' => 79,
            'question' => 'Which HTTP status commonly indicates successful creation of a resource?',
            'options' => ['201', '301', '403', '503'],
            'answer' => 0,
            'hint' => 'A new resource has been created successfully.'
        ],
        [
            'id' => 80,
            'question' => 'What makes an HTTP GET operation safe by design?',
            'options' => ['It must create a database row', 'It should not request a state-changing action', 'It must never use a cache', 'It must include a password in its URL'],
            'answer' => 1,
            'hint' => 'Retrieving a page should not perform a purchase or deletion.'
        ],
        [
            'id' => 81,
            'question' => 'What is the purpose of a subnet mask in IPv4?',
            'options' => ['Translate HTML into bytes', 'Choose a DNS domain name', 'Identify network and host portions of an address', 'Encrypt application payloads'],
            'answer' => 2,
            'hint' => 'Devices need to determine whether an address is local.'
        ],
        [
            'id' => 82,
            'question' => 'Which transport protocol provides an ordered reliable byte stream?',
            'options' => ['UDP', 'IP', 'ARP', 'TCP'],
            'answer' => 3,
            'hint' => 'Retransmission and sequencing support reliable delivery.'
        ],
        [
            'id' => 83,
            'question' => 'What does a network switch primarily use to forward Ethernet frames within a LAN?',
            'options' => ['MAC addresses', 'HTML element IDs', 'SQL primary keys', 'Domain suffixes'],
            'answer' => 0,
            'hint' => 'Forwarding at the data-link layer uses hardware addressing.'
        ],
        [
            'id' => 84,
            'question' => 'What is encapsulation in object-oriented programming?',
            'options' => ['Removing all methods', 'Keeping internal state behind a controlled interface', 'Putting all fields in global scope', 'Copying every class into one file'],
            'answer' => 1,
            'hint' => 'Access through methods can protect object invariants.'
        ],
        [
            'id' => 85,
            'question' => 'What is polymorphism?',
            'options' => ['Preventing method calls', 'Replacing every class with a loop', 'Using a common interface for different implementations', 'Storing all values as strings'],
            'answer' => 2,
            'hint' => 'Different objects can respond to the same operation.'
        ],
        [
            'id' => 86,
            'question' => 'When is composition useful in object design?',
            'options' => ['When every relationship must be inheritance', 'When all fields must be static', 'When methods must never change', 'When an object uses other objects to provide behaviour'],
            'answer' => 3,
            'hint' => 'Think of a has-a relationship.'
        ],
        [
            'id' => 87,
            'question' => 'What is a unit test intended to check?',
            'options' => ['A small isolated unit of behaviour', 'Only the production network speed', 'Every user journey simultaneously', 'Only visual colour choices'],
            'answer' => 0,
            'hint' => 'Dependencies can be replaced to focus the test.'
        ],
        [
            'id' => 88,
            'question' => 'What does an integration test check?',
            'options' => ['The physical size of a server', 'Whether components work together correctly', 'Only spelling in comments', 'Only one arithmetic operator'],
            'answer' => 1,
            'hint' => 'Interfaces and data exchange can fail between working units.'
        ],
        [
            'id' => 89,
            'question' => 'What is a regression test used for?',
            'options' => ['Replace source control', 'Remove the need for requirements', 'Detect a previously working behaviour that breaks after changes', 'Generate random passwords'],
            'answer' => 2,
            'hint' => 'Existing functionality needs protection during updates.'
        ],
        [
            'id' => 90,
            'question' => 'What is the purpose of a Git branch?',
            'options' => ['Encrypt the repository', 'Delete the commit history', 'Upload every file automatically', 'Develop a separate line of changes'],
            'answer' => 3,
            'hint' => 'Work can proceed independently before integration.'
        ],
        [
            'id' => 91,
            'question' => 'What does git fetch do?',
            'options' => ['Download remote objects and update remote-tracking references', 'Automatically merge every remote branch', 'Commit all local changes', 'Delete untracked files'],
            'answer' => 0,
            'hint' => 'Retrieving remote history is separate from integrating it.'
        ],
        [
            'id' => 92,
            'question' => 'What usually causes a Git merge conflict?',
            'options' => ['Running git status', 'Overlapping changes Git cannot reconcile automatically', 'A commit message containing spaces', 'Using more than one branch'],
            'answer' => 1,
            'hint' => 'A developer must decide how incompatible edits fit together.'
        ],
        [
            'id' => 93,
            'question' => 'What is the purpose of a pull request review?',
            'options' => ['Replace every automated test', 'Expose production passwords', 'Examine proposed changes before integration', 'Automatically prove all code is correct'],
            'answer' => 2,
            'hint' => 'Another developer can assess correctness and maintainability.'
        ],
        [
            'id' => 94,
            'question' => 'What is a non-functional requirement?',
            'options' => ['A list of button click handlers only', 'A database row value', 'A specific test user\'s name', 'A quality constraint such as response time'],
            'answer' => 3,
            'hint' => 'Consider how well the system must operate.'
        ],
        [
            'id' => 95,
            'question' => 'What is technical debt?',
            'options' => ['Future maintenance cost arising from expedient design choices', 'The price of all network cables', 'The number of users online', 'A required SQL data type'],
            'answer' => 0,
            'hint' => 'Short-term shortcuts can make later changes harder.'
        ],
        [
            'id' => 96,
            'question' => 'What does least privilege mean?',
            'options' => ['Disable permission checks for trusted users', 'Give only the permissions needed for a task', 'Give all users administrator access', 'Share one account across teams'],
            'answer' => 1,
            'hint' => 'Reduce damage if an account is misused.'
        ],
        [
            'id' => 97,
            'question' => 'Why use a CSRF token on a state-changing browser request?',
            'options' => ['Prevent all phishing messages', 'Replace login credentials', 'Help reject requests forged through another site', 'Encrypt the entire database'],
            'answer' => 2,
            'hint' => 'A third-party page should not act through a victim\'s session.'
        ],
        [
            'id' => 98,
            'question' => 'What is input allowlisting?',
            'options' => ['Accepting every value except a few known attacks', 'Removing all authentication', 'Logging passwords in plaintext', 'Accepting only explicitly permitted values or formats'],
            'answer' => 3,
            'hint' => 'Defining what is valid can be safer than listing what is invalid.'
        ],
        [
            'id' => 99,
            'question' => 'Why should an API validate an object ID against the current user\'s access?',
            'options' => ['Prevent access to another user\'s object', 'Ensure IDs are always sequential', 'Make URLs shorter', 'Replace transport encryption'],
            'answer' => 0,
            'hint' => 'Knowing an identifier does not grant permission.'
        ],
        [
            'id' => 100,
            'question' => 'What does API pagination achieve?',
            'options' => ['Disable filtering', 'Return a large collection in smaller portions', 'Encrypt every response', 'Remove all duplicate database keys'],
            'answer' => 1,
            'hint' => 'Bounded responses reduce transfer and processing work.'
        ],
        [
            'id' => 101,
            'question' => 'Why specify a shared data format between integrated systems?',
            'options' => ['So networking is unnecessary', 'So validation can be removed', 'So both systems interpret exchanged values consistently', 'So both systems must use the same language'],
            'answer' => 2,
            'hint' => 'Different implementations still need a common contract.'
        ],
        [
            'id' => 102,
            'question' => 'What is an idempotent operation?',
            'options' => ['It always returns a random value', 'It cannot fail', 'It must use UDP', 'Repeating it has the same intended effect as performing it once'],
            'answer' => 3,
            'hint' => 'Retries should not add another state change.'
        ],
        [
            'id' => 103,
            'question' => 'What is a race condition?',
            'options' => ['Behaviour depends on the timing of concurrent operations', 'A loop always ends at zero', 'A CSS animation runs too quickly', 'A compiler rejects a comment'],
            'answer' => 0,
            'hint' => 'Shared state can be read or changed in an unsafe order.'
        ],
        [
            'id' => 104,
            'question' => 'What does a stack\'s last-in first-out rule mean?',
            'options' => ['Items can never be removed', 'The most recently pushed item is removed first', 'The oldest item is removed first', 'Items are always sorted alphabetically'],
            'answer' => 1,
            'hint' => 'Think of taking the top plate from a pile.'
        ],
    ],
    'hard' => [
        [
            'id' => 9,
            'question' => 'Which technique helps prevent SQL injection?',
            'options' => ['Hiding the form', 'Prepared statements', 'Using more CSS', 'Renaming database tables'],
            'answer' => 1,
            'hint' => 'Think about separating query instructions from user-provided data.'
        ],
        [
            'id' => 10,
            'question' => 'Why should quiz answers be checked by the server?',
            'options' => ['To change browser colors', 'To remove JavaScript events', 'To prevent client-side score manipulation', 'To increase the number of questions'],
            'answer' => 2,
            'hint' => 'Consider whether a player can edit code running in their own browser.'
        ],
        [
            'id' => 11,
            'question' => 'Which Git operation combines changes from two branches?',
            'options' => ['git status', 'git fetch', 'git init', 'git merge'],
            'answer' => 3,
            'hint' => 'Think about bringing independent lines of development together.'
        ],
        [
            'id' => 12,
            'question' => 'Why regenerate a PHP session ID after login?',
            'options' => ['To reduce session fixation risk', 'To create a new database', 'To delete the user account', 'To increase the login timeout'],
            'answer' => 0,
            'hint' => 'Consider what happens if an attacker already knows an old session identifier.'
        ],
        [
            'id' => 105,
            'question' => 'Two requests read the same stock count then each subtract one. What prevents a lost update?',
            'options' => ['An atomic conditional UPDATE inside a transaction', 'A longer HTML form', 'A client-side delay', 'A non-unique index alone'],
            'answer' => 0,
            'hint' => 'The availability test and change must occur atomically.'
        ],
        [
            'id' => 106,
            'question' => 'Why can a transaction still need retry logic at serializable isolation?',
            'options' => ['Every transaction is committed twice', 'The database may abort a transaction to prevent an unsafe concurrent outcome', 'Serializable transactions never use locks', 'All statements become read-only'],
            'answer' => 1,
            'hint' => 'Stronger isolation can reject conflicting execution histories.'
        ],
        [
            'id' => 107,
            'question' => 'Which database property ensures committed changes survive a restart?',
            'options' => ['Isolation', 'Referential integrity', 'Durability', 'Atomicity'],
            'answer' => 2,
            'hint' => 'Consider what must happen after a successful commit is acknowledged.'
        ],
        [
            'id' => 108,
            'question' => 'A table stores a department name repeatedly with its department ID. What design reduces update anomalies?',
            'options' => ['Duplicate the name in more columns', 'Remove every primary key', 'Store all records in one text field', 'Move departments into a referenced department table'],
            'answer' => 3,
            'hint' => 'An attribute should depend on the key of the entity it describes.'
        ],
        [
            'id' => 109,
            'question' => 'Why can a LEFT JOIN followed by WHERE right_table.id IS NOT NULL behave like an INNER JOIN?',
            'options' => ['The filter removes unmatched rows with NULL right-side values', 'LEFT JOIN always ignores the WHERE clause', 'NULL equals every integer', 'The filter creates extra unmatched rows'],
            'answer' => 0,
            'hint' => 'Consider which rows survive the post-join condition.'
        ],
        [
            'id' => 110,
            'question' => 'Why does SQL use IS NULL rather than = NULL for a null test?',
            'options' => ['SQL forbids missing values', 'NULL comparisons produce unknown rather than ordinary equality', 'NULL is always zero', 'NULL is always an empty string'],
            'answer' => 1,
            'hint' => 'Missing information uses three-valued logic.'
        ],
        [
            'id' => 111,
            'question' => 'What is the main risk of building SQL identifiers directly from user input?',
            'options' => ['Identifiers cannot affect query structure', 'Using POST makes identifiers safe', 'Parameter binding usually cannot substitute identifiers, so an allowlist is needed', 'All identifiers are automatically escaped by HTML encoding'],
            'answer' => 2,
            'hint' => 'Column names are part of the query structure rather than data values.'
        ],
        [
            'id' => 112,
            'question' => 'Why use a unique constraint for an email instead of only checking before INSERT?',
            'options' => ['SELECT always locks the whole users table', 'Unique constraints encrypt emails', 'Application checks cannot read emails', 'Concurrent requests can pass the check before either inserts'],
            'answer' => 3,
            'hint' => 'The database must enforce the invariant at write time.'
        ],
        [
            'id' => 113,
            'question' => 'What problem does optimistic concurrency control using a version column detect?',
            'options' => ['Updating a record that changed since it was read', 'An expired DNS entry', 'An invalid CSS property', 'A missing source code comment'],
            'answer' => 0,
            'hint' => 'An update can require the previously observed version to match.'
        ],
        [
            'id' => 114,
            'question' => 'Why can retrying a payment POST after a timeout create a duplicate charge?',
            'options' => ['TLS always retries payments twice', 'The first request may have committed before its response was lost', 'A timeout proves the server rolled back', 'POST requests cannot carry identifiers'],
            'answer' => 1,
            'hint' => 'An uncertain response does not establish whether the action occurred.'
        ],
        [
            'id' => 115,
            'question' => 'How can an idempotency key protect a retried payment request?',
            'options' => ['Skip all authentication', 'Use the amount as the only global key', 'Store and reuse the outcome for the same authorised operation key', 'Generate a new key for every retry'],
            'answer' => 2,
            'hint' => 'The retry must be recognised as the same logical operation.'
        ],
        [
            'id' => 116,
            'question' => 'What does eventual consistency permit?',
            'options' => ['Permanent loss of all acknowledged writes by definition', 'All reads always seeing the latest write', 'Transactions never requiring validation', 'Temporary differences between replicas before convergence'],
            'answer' => 3,
            'hint' => 'Replicas may receive updates at different times.'
        ],
        [
            'id' => 117,
            'question' => 'During a network partition, what trade-off does CAP describe?',
            'options' => ['Maintaining linearizable consistency versus availability for every request', 'CPU speed versus RAM size', 'Encryption versus compression', 'Disk size versus monitor resolution'],
            'answer' => 0,
            'hint' => 'The trade-off concerns behaviour while replicas cannot communicate.'
        ],
        [
            'id' => 118,
            'question' => 'What does a database deadlock involve?',
            'options' => ['A session expiring normally', 'Transactions waiting on each other\'s held resources in a cycle', 'A query returning no rows', 'A table having no indexes'],
            'answer' => 1,
            'hint' => 'No participant in the waiting cycle can proceed unaided.'
        ],
        [
            'id' => 119,
            'question' => 'Why acquire shared resources in a consistent order?',
            'options' => ['Remove all network delays', 'Avoid all authentication checks', 'Reduce circular waits that cause deadlocks', 'Guarantee every query uses an index'],
            'answer' => 2,
            'hint' => 'A consistent ordering prevents conflicting lock acquisition sequences.'
        ],
        [
            'id' => 120,
            'question' => 'What is a key difference between hashing and encryption?',
            'options' => ['Both always require the same decryption key', 'Hashing always preserves plaintext length', 'Encryption never uses keys', 'Hashing is designed to be one-way while encryption is reversible with a key'],
            'answer' => 3,
            'hint' => 'Password verification needs comparison without recovering the original secret.'
        ],
        [
            'id' => 121,
            'question' => 'Why use a unique salt when hashing passwords?',
            'options' => ['Prevent equal passwords from sharing identical stored hashes and hinder precomputed attacks', 'Make passwords recoverable by administrators', 'Replace the password with public text', 'Eliminate the need for a slow password hash'],
            'answer' => 0,
            'hint' => 'A per-password value separates otherwise identical inputs.'
        ],
        [
            'id' => 122,
            'question' => 'What does a valid digital signature primarily establish?',
            'options' => ['Guaranteed availability of the sender', 'Integrity and origin relative to the signing key', 'Confidentiality of the entire message', 'Guaranteed truth of every statement'],
            'answer' => 1,
            'hint' => 'Verification ties unchanged content to a private-key operation.'
        ],
        [
            'id' => 123,
            'question' => 'Why is checking only a JWT signature insufficient for authorisation?',
            'options' => ['JWT payloads are always encrypted', 'A signature grants access to every resource', 'Expiry, issuer, audience and required permissions also need validation', 'Signed tokens can never expire'],
            'answer' => 2,
            'hint' => 'A valid token must still be appropriate for the request.'
        ],
        [
            'id' => 124,
            'question' => 'Why should password-reset tokens be single-use and expire quickly?',
            'options' => ['Make password hashes shorter', 'Avoid the need for HTTPS', 'Allow reset links to be shared safely', 'Limit the opportunity to reuse a stolen token'],
            'answer' => 3,
            'hint' => 'A reset link temporarily acts as an account credential.'
        ],
        [
            'id' => 125,
            'question' => 'What is a stored cross-site scripting attack?',
            'options' => ['Malicious script content is saved and later rendered unsafely to users', 'A server sends a normal redirect', 'A browser blocks a third-party cookie', 'A database rejects a foreign key'],
            'answer' => 0,
            'hint' => 'The dangerous content persists before reaching another browser.'
        ],
        [
            'id' => 126,
            'question' => 'Why does HTML escaping alone not make an untrusted URL safe in a link?',
            'options' => ['HTTPS disables all HTML parsing', 'A dangerous URL scheme still needs validation', 'HTML escaping validates every protocol', 'All URLs are safe in quoted attributes'],
            'answer' => 1,
            'hint' => 'Encoding for markup and checking the URL\'s meaning are separate steps.'
        ],
        [
            'id' => 127,
            'question' => 'What is server-side request forgery?',
            'options' => ['Modifying a local Git commit message', 'Duplicating an HTML ID', 'Tricking a server into making requests to unintended destinations', 'Guessing a user\'s CSS class'],
            'answer' => 2,
            'hint' => 'A backend fetch may reach internal services unavailable to the attacker.'
        ],
        [
            'id' => 128,
            'question' => 'Why should secrets stay out of a frontend JavaScript bundle?',
            'options' => ['Minification provides strong encryption', 'Browsers never cache scripts', 'Only administrators can view scripts', 'Users can inspect downloaded code and extract them'],
            'answer' => 3,
            'hint' => 'Anything delivered to a client must be treated as visible.'
        ],
        [
            'id' => 129,
            'question' => 'What is the purpose of rotating a refresh token after use?',
            'options' => ['Help detect or limit replay of a stolen refresh token', 'Make an access token valid forever', 'Remove the need for token storage', 'Publish session credentials safely'],
            'answer' => 0,
            'hint' => 'Previously consumed credentials should no longer work.'
        ],
        [
            'id' => 130,
            'question' => 'Why must access control be checked on every protected API request?',
            'options' => ['An object ID proves ownership', 'A caller can bypass the UI and invoke the endpoint directly', 'Hidden buttons enforce server permissions', 'Browsers prevent manual HTTP requests'],
            'answer' => 1,
            'hint' => 'Permission belongs at the resource boundary.'
        ],
        [
            'id' => 131,
            'question' => 'What does TLS certificate hostname validation prevent?',
            'options' => ['Every denial-of-service attack', 'All application logic bugs', 'Accepting a certificate for an unrelated server name', 'All malware infections'],
            'answer' => 2,
            'hint' => 'Trust in an issuer alone does not identify the intended host.'
        ],
        [
            'id' => 132,
            'question' => 'Why can UDP be suitable for real-time voice traffic?',
            'options' => ['UDP guarantees delivery order', 'UDP encrypts audio automatically', 'UDP prevents all packet loss', 'Late retransmitted audio may be less useful than tolerating some loss'],
            'answer' => 3,
            'hint' => 'Timeliness and reliability have different value for live media.'
        ],
        [
            'id' => 133,
            'question' => 'What happens when an IPv4 packet\'s TTL reaches zero at a router?',
            'options' => ['The router discards it, normally sending an ICMP time-exceeded response', 'The router increases it to infinity', 'It becomes an Ethernet broadcast', 'It is delivered regardless of destination'],
            'answer' => 0,
            'hint' => 'The field bounds how long packets can circulate.'
        ],
        [
            'id' => 134,
            'question' => 'Why does a DNS TTL affect failover timing?',
            'options' => ['TTL encrypts new IP addresses', 'Resolvers may continue using cached records until their TTL expires', 'TTL forces every client to refresh immediately', 'TTL is the server\'s CPU clock speed'],
            'answer' => 1,
            'hint' => 'Changing an authoritative record does not erase every cached copy.'
        ],
        [
            'id' => 135,
            'question' => 'What problem does backpressure address in an event pipeline?',
            'options' => ['DNS records expiring early', 'HTML lacking headings', 'Producers outpacing consumers and building an unbounded backlog', 'Passwords using too few symbols'],
            'answer' => 2,
            'hint' => 'The input rate must respect processing capacity.'
        ],
        [
            'id' => 136,
            'question' => 'Why should an event consumer tolerate duplicate delivery?',
            'options' => ['Every broker guarantees exactly one delivery universally', 'Duplicates always prove an attack', 'Consumers cannot store identifiers', 'At-least-once delivery may redeliver an already processed event'],
            'answer' => 3,
            'hint' => 'Acknowledgements can be lost after successful processing.'
        ],
        [
            'id' => 137,
            'question' => 'How does a transactional outbox help publish database changes as events?',
            'options' => ['Save the change and an event record in one database transaction for later delivery', 'Publish first and ignore database failures', 'Store all events only in browser memory', 'Remove the need for consumers'],
            'answer' => 0,
            'hint' => 'It closes the gap between committing data and recording publication work.'
        ],
        [
            'id' => 138,
            'question' => 'What is the risk of synchronous slow work in a browser event handler?',
            'options' => ['It disables HTML validation permanently', 'It blocks the main thread and delays UI responses', 'It automatically starts a worker', 'It makes all fetch calls synchronous'],
            'answer' => 1,
            'hint' => 'Rendering and many input handlers share the main thread.'
        ],
        [
            'id' => 139,
            'question' => 'Why can a closure keep a variable accessible after its outer function returns?',
            'options' => ['It converts every value to a global', 'It prevents all garbage collection forever', 'It retains access to its lexical environment', 'It copies the entire database'],
            'answer' => 2,
            'hint' => 'A function carries access to the scope where it was created.'
        ],
        [
            'id' => 140,
            'question' => 'Why does a shallow copy not isolate changes to nested objects?',
            'options' => ['All primitive values remain linked', 'Shallow copies always return the original outer object', 'Objects cannot contain other objects', 'Nested references are still shared'],
            'answer' => 3,
            'hint' => 'Copying the outer container does not recursively copy its contents.'
        ],
        [
            'id' => 141,
            'question' => 'What must a recursive algorithm have to terminate for valid inputs?',
            'options' => ['A reachable base case and progress toward it', 'Only global variables', 'A network connection', 'An empty return value in every branch'],
            'answer' => 0,
            'hint' => 'Each recursive step should reduce the remaining problem.'
        ],
        [
            'id' => 142,
            'question' => 'For a sorted array, what is binary search\'s worst-case comparison complexity?',
            'options' => ['O(2 to the n)', 'O(log n)', 'O(n squared)', 'O(n log n)'],
            'answer' => 1,
            'hint' => 'Each comparison discards about half the remaining search space.'
        ],
        [
            'id' => 143,
            'question' => 'What is the main benefit of dependency injection for testing?',
            'options' => ['Every dependency becomes global', 'Runtime errors become impossible', 'Dependencies can be replaced with controlled implementations', 'All tests become unnecessary'],
            'answer' => 2,
            'hint' => 'A test can provide a substitute for external services.'
        ],
        [
            'id' => 144,
            'question' => 'Which design best follows the single responsibility principle?',
            'options' => ['Put all system operations in one class', 'Give every class only one line', 'Use inheritance for every helper', 'Separate invoice calculation from email delivery'],
            'answer' => 3,
            'hint' => 'Different reasons to change suggest separate responsibilities.'
        ],
        [
            'id' => 145,
            'question' => 'What does the Liskov substitution principle require?',
            'options' => ['Subtypes preserve the behavioural expectations of their base type', 'Every subtype adds more required preconditions', 'Subtypes must share identical source code', 'Inheritance must never use interfaces'],
            'answer' => 0,
            'hint' => 'Callers should still work correctly when given a subtype.'
        ],
        [
            'id' => 146,
            'question' => 'What does the dependency inversion principle favour?',
            'options' => ['Removing interfaces from all code', 'High-level policy depending on abstractions rather than concrete low-level details', 'Every module directly constructing every dependency', 'Making all classes static'],
            'answer' => 1,
            'hint' => 'Stable contracts separate policy from implementation choices.'
        ],
        [
            'id' => 147,
            'question' => 'Why test behaviour rather than private implementation details?',
            'options' => ['Behaviour tests require no assertions', 'Implementation tests always run slower', 'Refactoring internals should not break tests when observable behaviour is unchanged', 'Private methods can never have bugs'],
            'answer' => 2,
            'hint' => 'Tests should protect a contract rather than a particular code arrangement.'
        ],
        [
            'id' => 148,
            'question' => 'Why is git revert often suitable for undoing a shared commit?',
            'options' => ['It deletes the remote repository', 'It removes every later commit', 'It automatically resolves every conflict', 'It records a new inverse commit without rewriting shared history'],
            'answer' => 3,
            'hint' => 'Other developers may already depend on the published history.'
        ],
        [
            'id' => 149,
            'question' => 'What is a time-of-check to time-of-use vulnerability?',
            'options' => ['A checked condition changes before the protected operation uses it', 'A timer displays rounded seconds', 'A certificate contains an expiry date', 'A password contains a timestamp'],
            'answer' => 0,
            'hint' => 'Validation and action must not rely on an unsafe gap.'
        ],
        [
            'id' => 150,
            'question' => 'Why should a server save a quiz result and mark its attempt complete atomically?',
            'options' => ['It makes random selection deterministic', 'A partial failure or retry could otherwise produce inconsistent state or duplicate results', 'It lets the frontend choose the score', 'It removes the need for authentication'],
            'answer' => 1,
            'hint' => 'Related state changes should succeed together under concurrency.'
        ],
    ],
];
