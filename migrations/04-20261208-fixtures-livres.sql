-- Migration 04: jeu de donnees de test pour le catalogue (auteurs, genres,
-- editeurs et livres avec leur couverture). SQLite.

INSERT OR IGNORE INTO auteur (id, nom, prenom) VALUES
    (1, 'Saint-Exupéry', 'Antoine de'),
    (2, 'Hugo', 'Victor'),
    (3, 'Herbert', 'Frank'),
    (4, 'Camus', 'Albert'),
    (5, 'Orwell', 'George'),
    (6, 'Rowling', 'J. K.'),
    (7, 'Tolkien', 'J. R. R.');

INSERT OR IGNORE INTO genre (id, nom) VALUES
    (1, 'Roman'),
    (2, 'Science-fiction'),
    (3, 'Fantastique'),
    (4, 'Classique'),
    (5, 'Jeunesse'),
    (6, 'Policier');

INSERT OR IGNORE INTO editeur (id, nom) VALUES
    (1, 'Gallimard'),
    (2, 'Le Livre de Poche'),
    (3, 'Robert Laffont'),
    (4, 'Christian Bourgois'),
    (5, 'Flammarion');

INSERT OR IGNORE INTO livre
    (id, titre, id_auteur, annee_pub, id_genre, id_editeur, resume, couverture)
VALUES
    (1, 'Le Petit Prince', 1, 1943, 5, 1,
     'Un aviateur en panne dans le désert rencontre un jeune prince venu d''une autre planète. Un conte poétique sur l''amitié, la responsabilité et le sens de la vie.',
     'uploads/le-petit-prince.jpg'),
    (2, 'Les Misérables', 2, 1862, 4, 2,
     'L''histoire de Jean Valjean, ancien bagnard en quête de rédemption, dans la France du XIXe siècle. Une grande fresque sociale et humaine.',
     'uploads/les-miserables.jpg'),
    (3, 'Dune', 3, 1965, 2, 3,
     'Sur la planète désertique Arrakis, le jeune Paul Atréides doit survivre aux luttes pour l''épice, la ressource la plus précieuse de l''univers.',
     'uploads/dune.jpg'),
    (4, 'L''Étranger', 4, 1942, 1, 1,
     'Meursault apprend la mort de sa mère puis commet un meurtre sous le soleil d''Alger. Un roman sur l''absurde et l''indifférence.',
     'uploads/l-etranger.jpg'),
    (5, '1984', 5, 1949, 2, 1,
     'Dans un régime totalitaire surveillé par Big Brother, Winston Smith tente de préserver sa liberté de penser.',
     'uploads/1984.jpg'),
    (6, 'Notre-Dame de Paris', 2, 1831, 4, 2,
     'Autour de la cathédrale de Paris, Quasimodo, Esmeralda et Frollo vivent un drame de passion et de fatalité.',
     'uploads/notre-dame-de-paris.jpg'),
    (7, 'Harry Potter à l''école des sorciers', 6, 1997, 3, 1,
     'Le jour de ses onze ans, Harry découvre qu''il est sorcier et fait son entrée à l''école de Poudlard.',
     'uploads/harry-potter-a-l-ecole-des-sorciers.jpg'),
    (8, 'Le Seigneur des anneaux', 7, 1954, 3, 4,
     'Frodon doit détruire l''Anneau unique pour sauver la Terre du Milieu de la puissance du Seigneur des ténèbres.',
     'uploads/le-seigneur-des-anneaux.jpg');
