import './bootstrap';
import '../scss/app.scss';


import Alpine from 'alpinejs';
import 'flowbite';
import { activarDocumentos } from './lib/documentos';

activarDocumentos();

window.Alpine = Alpine;
Alpine.start();
