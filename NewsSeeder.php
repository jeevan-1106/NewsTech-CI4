<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class NewsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $users = [
            [
                'name'          => 'Site Admin',
                'email'         => 'admin@newstech.local',
                'password_hash' => password_hash('Admin@123', PASSWORD_DEFAULT),
                'role'          => 'admin',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Elena Editor',
                'email'         => 'editor@newstech.local',
                'password_hash' => password_hash('Editor@123', PASSWORD_DEFAULT),
                'role'          => 'editor',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Rohan Reporter',
                'email'         => 'reporter@newstech.local',
                'password_hash' => password_hash('Reporter@123', PASSWORD_DEFAULT),
                'role'          => 'reporter',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'name'          => 'Asha Reader',
                'email'         => 'reader@newstech.local',
                'password_hash' => password_hash('Reader@123', PASSWORD_DEFAULT),
                'role'          => 'reader',
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ];

        foreach ($users as $u) {
            $exists = $this->db->table('users')->where('email', $u['email'])->get()->getRowArray();
            if (!$exists) {
                $this->db->table('users')->insert($u);
            }
        }

        $categories = [
            ['name' => 'Artificial Intelligence', 'slug' => 'artificial-intelligence', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Smartphones', 'slug' => 'smartphones', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cybersecurity', 'slug' => 'cybersecurity', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Space Technology', 'slug' => 'space-technology', 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($categories as $c) {
            $exists = $this->db->table('categories')->where('slug', $c['slug'])->get()->getRowArray();
            if (!$exists) {
                $this->db->table('categories')->insert($c);
            }
        }

        $userMap = [];
        foreach ($this->db->table('users')->get()->getResultArray() as $row) {
            $userMap[$row['email']] = (int)$row['id'];
        }
        $catMap = [];
        foreach ($this->db->table('categories')->get()->getResultArray() as $row) {
            $catMap[$row['slug']] = (int)$row['id'];
        }

        $articles = [
            [
                'category_id'  => $catMap['artificial-intelligence'],
                'author_id'    => $userMap['reporter@newstech.local'],
                'title'        => 'AI Tools Are Becoming More Useful',
                'slug'         => 'ai-tools-are-becoming-more-useful',
                'summary'      => 'AI tools are being used for learning, writing and everyday tasks.',
                'body'         => 'AI tools can help summarize information, generate ideas and complete repetitive tasks. Students and businesses are exploring ways to use them responsibly. Always check AI-generated information for accuracy and verify primary sources.',
                'image'        => 'ai.png',
                'status'       => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            ],
            [
                'category_id'  => $catMap['smartphones'],
                'author_id'    => $userMap['editor@newstech.local'],
                'title'        => 'Smartphones Continue to Improve',
                'slug'         => 'smartphones-continue-to-improve',
                'summary'      => 'New phone features focus on cameras, battery life and performance.',
                'body'         => 'Smartphone makers continue to improve camera quality, battery efficiency and performance. Buyers should compare price, long-term software support and battery endurance before choosing a device.',
                'image'        => 'phone.png',
                'status'       => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            ],
            [
                'category_id'  => $catMap['cybersecurity'],
                'author_id'    => $userMap['reporter@newstech.local'],
                'title'        => 'Why Strong Passwords Matter',
                'slug'         => 'why-strong-passwords-matter',
                'summary'      => 'Good password habits help protect online accounts.',
                'body'         => 'Use a different, strong password for each account and store credentials in a trusted password manager. Multi-factor authentication adds another layer of protection against credential stuffing and phishing.',
                'image'        => 'security.png',
                'status'       => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
            ],
            [
                'category_id'  => $catMap['space-technology'],
                'author_id'    => $userMap['admin@newstech.local'],
                'title'        => 'Satellites Help Connect Remote Areas',
                'slug'         => 'satellites-help-connect-remote-areas',
                'summary'      => 'Satellite systems can provide communication where network coverage is limited.',
                'body'         => 'Communication satellites can help deliver internet and emergency services to remote regions. Engineering challenges include launch costs, signal latency, interference and managing orbital debris responsibly.',
                'image'        => 'satellite.png',
                'status'       => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
            ],
            [
                'category_id'  => $catMap['artificial-intelligence'],
                'author_id'    => $userMap['editor@newstech.local'],
                'title'        => 'Open Weights Models Run Locally on Laptops',
                'slug'         => 'open-weights-models-run-locally-on-laptops',
                'summary'      => 'Quantized AI models allow developers to test inference offline.',
                'body'         => 'Advances in model quantization and unified memory hardware mean small language models can now run directly on developer laptops without cloud latency, enabling private offline prototyping.',
                'image'        => 'ai.png',
                'status'       => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
            ],
            [
                'category_id'  => $catMap['cybersecurity'],
                'author_id'    => $userMap['admin@newstech.local'],
                'title'        => 'Passkeys Replace Traditional Logins',
                'slug'         => 'passkeys-replace-traditional-logins',
                'summary'      => 'Phishing-resistant FIDO2 credentials are rolling out across major sites.',
                'body'         => 'Passkeys use public-key cryptography bound to a user device, eliminating shared secrets that attackers can phish or replay. Major browsers and mobile operating systems now support synced passkeys natively.',
                'image'        => 'security.png',
                'status'       => 'published',
                'published_at' => date('Y-m-d H:i:s', strtotime('-6 days')),
            ],
            [
                'category_id'  => $catMap['smartphones'],
                'author_id'    => $userMap['reporter@newstech.local'],
                'title'        => 'Upcoming Foldable Phone Durability Review',
                'slug'         => 'upcoming-foldable-phone-durability-review',
                'summary'      => 'Draft preview: testing hinge seals and ultra-thin glass over 30 days.',
                'body'         => 'This draft article is authored by Rohan Reporter and awaiting editorial approval before publishing.',
                'image'        => 'phone.png',
                'status'       => 'draft',
                'published_at' => null,
            ],
        ];

        foreach ($articles as $a) {
            $exists = $this->db->table('articles')->where('slug', $a['slug'])->get()->getRowArray();
            if (!$exists) {
                $a['created_at'] = $now;
                $a['updated_at'] = $now;
                $this->db->table('articles')->insert($a);
            }
        }

        $firstArticle = $this->db->table('articles')->where('slug', 'ai-tools-are-becoming-more-useful')->get()->getRowArray();
        if ($firstArticle) {
            $commentCount = $this->db->table('comments')->where('article_id', $firstArticle['id'])->countAllResults();
            if ($commentCount === 0) {
                $this->db->table('comments')->insertBatch([
                    [
                        'article_id'  => $firstArticle['id'],
                        'user_id'     => $userMap['reader@newstech.local'],
                        'author_name' => 'Asha Reader',
                        'body'        => 'Helpful breakdown of responsible AI usage for coursework.',
                        'status'      => 'approved',
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                    [
                        'article_id'  => $firstArticle['id'],
                        'user_id'     => $userMap['reader@newstech.local'],
                        'author_name' => 'Asha Reader',
                        'body'        => 'Pending moderation sample comment for editor review.',
                        'status'      => 'pending',
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ],
                ]);
            }
        }
    }
}
